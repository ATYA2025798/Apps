<?php

namespace App\Http\Controllers\Api;

use App\Actions\Requests\RespondToRequest;
use App\Domain\Compatibility\BloodCompatibility;
use App\Domain\Matching\DonorMatcher;
use App\Enums\BloodType;
use App\Enums\ResponseStatus;
use App\Enums\Urgency;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\DonorProfileRequest;
use App\Http\Resources\BloodRequestResource;
use App\Http\Resources\DonationResource;
use App\Http\Resources\DonorResource;
use App\Http\Resources\EligibilityResource;
use App\Http\Resources\ResponseResource;
use App\Models\BloodRequest;
use App\Models\Donor;
use App\Support\Geo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

/** Donor app endpoints (spec §4). */
class DonorController extends Controller
{
    /** The signed-in donor's profile, eligibility and impact stats. */
    public function show(Request $request): DonorResource
    {
        return new DonorResource($this->donor($request));
    }

    /**
     * Create (first call) or update the profile. Coordinates are rounded to ~1 km before storage.
     * `last_donation_at` is a self-reported baseline and can only be set until a hospital confirms a donation.
     */
    public function update(DonorProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();
        foreach (['lat', 'lng'] as $k) {
            if (array_key_exists($k, $data)) {
                $data[$k] = Geo::approximate($data[$k] !== null ? (float) $data[$k] : null);
            }
        }

        $donor = $user->donor;
        if ($donor && (array_key_exists('last_donation_at', $data) || array_key_exists('last_donation_component', $data))
            && $donor->confirmedDonations()->exists()) {
            $same = ($data['last_donation_at'] ?? null) === $donor->last_donation_at?->toDateString();
            if (! $same) {
                throw new BusinessRuleException(__('nabd.errors.baseline_locked'), 'last_donation_at');
            }
            unset($data['last_donation_at'], $data['last_donation_component']);
        }

        $created = $donor === null;
        $donor = DB::transaction(function () use ($user, $donor, $data) {
            if (! $donor) {
                $donor = Donor::query()->create($data + [
                    'user_id' => $user->id,
                    'phone' => $user->phone,
                    'notify_radius_km' => config('nabd.radius_km.default'),
                    'available' => true,
                ]);
            } else {
                $donor->update($data);
            }
            if (isset($data['name'])) {
                $user->update(['name' => $data['name']]);
            }

            return $donor;
        });

        return (new DonorResource($donor->refresh()))->response()->setStatusCode($created ? 201 : 200);
    }

    /** Quick toggle from the home screen. */
    public function availability(Request $request): DonorResource
    {
        $data = $request->validate(['available' => ['required', 'boolean']]);
        $donor = $this->donor($request);
        $donor->update(['available' => $data['available']]);

        return new DonorResource($donor);
    }

    /** Next allowed donation date (guidance) for the countdown circle. */
    public function eligibility(Request $request): JsonResponse
    {
        return response()->json(['data' => EligibilityResource::payload($this->donor($request))]);
    }

    /**
     * Open requests from verified hospitals that this donor's blood can serve, within reach
     * (or ones the donor was notified about / already answered). Ordered by urgency, then distance.
     */
    public function nearby(Request $request): AnonymousResourceCollection
    {
        $donor = $this->donor($request);
        $recipientTypes = array_map(fn (BloodType $t) => $t->value, BloodCompatibility::recipientsOf($donor->blood_type));
        $eligible = $donor->isEligible();

        $requests = BloodRequest::query()->open()
            ->with('hospital')
            ->whereHas('hospital', fn ($h) => $h->whereNotNull('verified_at'))
            ->get()
            ->filter(fn (BloodRequest $r) => BloodCompatibility::canDonate($donor->blood_type, $r->blood_type, $r->component))
            ->map(function (BloodRequest $r) use ($donor, $eligible) {
                $reach = DonorMatcher::reach($donor, $r->hospital);
                $response = $r->responses()->where('donor_id', $donor->id)->first();
                $notified = $r->notifications()->where('donor_id', $donor->id)->exists();
                if ($reach === false && ! $notified && ! $response) {
                    return null;
                }
                $r->distance_km = $reach === false ? null : $reach;
                $r->my_response = $response ? (new ResponseResource($response))->resolve() : null;
                $r->can_accept = $eligible && (! $response || ! $response->status->isFinal());

                return $r;
            })
            ->filter()
            ->sortBy(fn (BloodRequest $r) => [$r->urgency->rank(), $r->distance_km ?? 9999, $r->created_at->timestamp])
            ->values();

        return BloodRequestResource::collection($requests)->additional([
            'meta' => ['eligible' => $eligible, 'compatible_recipients' => $recipientTypes, 'disclaimer' => __('nabd.disclaimer')],
        ]);
    }

    /** A single request as the donor sees it (compatible ones only). */
    public function showRequest(Request $request, BloodRequest $bloodRequest): BloodRequestResource
    {
        $donor = $this->donor($request);
        $response = $bloodRequest->responses()->where('donor_id', $donor->id)->first();
        abort_unless(
            BloodCompatibility::canDonate($donor->blood_type, $bloodRequest->blood_type, $bloodRequest->component) || $response,
            404,
        );
        $reach = DonorMatcher::reach($donor, $bloodRequest->hospital);
        $bloodRequest->distance_km = $reach === false ? null : $reach;
        $bloodRequest->my_response = $response ? (new ResponseResource($response))->resolve() : null;
        $bloodRequest->coming = $bloodRequest->responses()->whereNull('released_at')->where('donor_id', '!=', $donor->id)
            ->whereIn('status', [ResponseStatus::Accepted->value, ResponseStatus::Arrived->value])->count();
        $bloodRequest->can_accept = $bloodRequest->isOpen() && $donor->isEligible() && (! $response || ! $response->status->isFinal());

        return new BloodRequestResource($bloodRequest);
    }

    /** `POST requests/{id}/respond` {action: accept|decline}. */
    public function respond(Request $request, BloodRequest $bloodRequest, RespondToRequest $respond): JsonResponse
    {
        $data = $request->validate(['action' => ['required', 'in:accept,decline']]);
        $donor = $this->donor($request);
        abort_unless(
            BloodCompatibility::canDonate($donor->blood_type, $bloodRequest->blood_type, $bloodRequest->component)
            || $bloodRequest->responses()->where('donor_id', $donor->id)->exists(),
            404,
        );

        return (new ResponseResource($respond->handle($donor, $bloodRequest, $data['action'])))->response()->setStatusCode(200);
    }

    /** Donation history + impact badge. */
    public function donations(Request $request): AnonymousResourceCollection
    {
        $donor = $this->donor($request);
        $donations = $donor->confirmedDonations()->with('hospital')->orderByDesc('donated_on')->paginate(min(100, $request->integer('per_page', 50)));

        return DonationResource::collection($donations)->additional([
            'meta_stats' => (new DonorResource($donor))->resolve()['stats'],
        ]);
    }

    /** Static options for the registration screens (cities, blood types, urgency labels). */
    public function options(): JsonResponse
    {
        return response()->json(['data' => [
            'cities' => array_keys(config('nabd.cities')),
            'blood_types' => BloodType::values(),
            'urgency' => Urgency::options(),
            'radius_km' => config('nabd.radius_km'),
            'disclaimer' => __('nabd.disclaimer'),
        ]]);
    }

    private function donor(Request $request): Donor
    {
        $donor = $request->user()->donor;
        if (! $donor) {
            throw new BusinessRuleException(__('nabd.errors.profile_required'), 'profile');
        }

        return $donor;
    }
}
