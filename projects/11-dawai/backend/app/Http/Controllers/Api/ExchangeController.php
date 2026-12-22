<?php

namespace App\Http\Controllers\Api;

use App\Actions\Exchange\CloseOffer;
use App\Actions\Exchange\CreateOffer;
use App\Actions\Exchange\TransferFlow;
use App\Enums\OfferReason;
use App\Http\Controllers\Controller;
use App\Http\Resources\OfferResource;
use App\Http\Resources\TransferResource;
use App\Models\ExchangeOffer;
use App\Models\Pharmacy;
use App\Models\TransferRequest;
use App\Support\Clock;
use App\Support\Geo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/** Exchange board between pharmacies + the transfer life-cycle. */
class ExchangeController extends Controller
{
    /**
     * GET /exchange/offers?near=lat,lng&mine=1&q= — open offers on the board, nearest first
     * (from `near`, or from the user's own pharmacy). Offers whose batch is < 30 days from expiry are hidden.
     */
    public function offers(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', ExchangeOffer::class);
        $data = $request->validate(['near' => ['nullable', 'regex:/^-?\d+(\.\d+)?,-?\d+(\.\d+)?$/'], 'mine' => ['nullable', 'boolean'], 'q' => ['nullable', 'string', 'max:80']]);
        $user = $request->user();
        $minDate = Clock::today()->addDays((int) config('dawai.exchange_min_days_to_expiry'))->toDateString();

        $q = ExchangeOffer::query()->with(['pharmacy', 'batch.medicine.activeIngredient'])
            ->when($request->boolean('mine'),
                fn (Builder $q) => $q->forPharmacy($user)->where('status', '!=', 'closed'),
                fn (Builder $q) => $q->openOnBoard()->whereHas('batch', fn (Builder $b) => $b->whereDate('expiry_date', '>=', $minDate)))
            ->when($data['q'] ?? null, fn (Builder $q, $term) => $q->whereHas('batch.medicine', fn (Builder $m) => $m->search($term)));

        [$lat, $lng] = isset($data['near']) ? array_map('floatval', explode(',', $data['near'])) : [$user->pharmacy?->lat, $user->pharmacy?->lng];
        $q->withCount(['requests as pending_requests_count' => fn (Builder $r) => $r->where('status', 'requested')]);
        if ($lat !== null && $lng !== null) {
            // Rough nearest-first in SQL so the 200-row cap keeps the closest offers; exact km is computed below.
            $q->orderBy(Pharmacy::query()
                ->selectRaw('COALESCE((lat - ?) * (lat - ?) + (lng - ?) * (lng - ?), 1e12)', [$lat, $lat, $lng, $lng])
                ->whereColumn('pharmacies.id', 'exchange_offers.pharmacy_id'));
        }
        $offers = $q->limit(200)->get()->each(function (ExchangeOffer $o) use ($lat, $lng) {
            if ($lat !== null && $o->pharmacy) {
                $o->setAttribute('distance_km', round(Geo::distanceKm($lat, $lng, $o->pharmacy->lat, $o->pharmacy->lng), 2));
            }
        })->sortBy(fn (ExchangeOffer $o) => [$o->getAttribute('distance_km') ?? PHP_FLOAT_MAX, $o->batch?->expiry_date?->timestamp])->values();

        return OfferResource::collection($offers);
    }

    /** POST /exchange/offers {batch_id, quantity, price_minor, reason, expires_on?, note?} */
    public function store(Request $request, CreateOffer $create): JsonResponse
    {
        $this->authorize('create', ExchangeOffer::class);
        $data = $request->validate([
            'batch_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:1'],
            'price_minor' => ['required', 'integer', 'min:0', 'max:100000000'],
            'reason' => ['required', Rule::enum(OfferReason::class)],
            'expires_on' => ['nullable', 'date_format:Y-m-d'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        return (new OfferResource($create->handle($request->user(), $data)->load(['pharmacy', 'batch.medicine.activeIngredient'])))
            ->response()->setStatusCode(201);
    }

    /** POST /exchange/offers/{offer}/close */
    public function close(Request $request, ExchangeOffer $offer, CloseOffer $close): OfferResource
    {
        $this->authorize('update', $offer);

        return new OfferResource($close->handle($request->user(), $offer)->load(['pharmacy', 'batch.medicine.activeIngredient']));
    }

    /** POST /exchange/offers/{offer}/requests {quantity, note?} */
    public function request(Request $request, ExchangeOffer $offer, TransferFlow $flow): JsonResponse
    {
        $this->authorize('request', $offer);
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1'], 'note' => ['nullable', 'string', 'max:500']]);

        return (new TransferResource($flow->request($request->user(), $offer, (int) $data['quantity'], $data['note'] ?? null)->load(['offer.batch.medicine', 'fromPharmacy', 'toPharmacy'])))
            ->response()->setStatusCode(201);
    }

    /** GET /transfers?direction=incoming|outgoing&status= — requests involving my pharmacy. */
    public function transfers(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', TransferRequest::class);
        $data = $request->validate(['direction' => ['nullable', Rule::in(['incoming', 'outgoing'])], 'status' => ['nullable', 'string', 'max:12']]);
        $pid = $request->user()->pharmacy_id;

        return TransferResource::collection(
            TransferRequest::query()->visibleTo($request->user())->with(['offer.batch.medicine', 'fromPharmacy', 'toPharmacy'])
                ->when(($data['direction'] ?? null) === 'outgoing', fn ($q) => $q->where('from_pharmacy_id', $pid))
                ->when(($data['direction'] ?? null) === 'incoming', fn ($q) => $q->where('to_pharmacy_id', $pid))
                ->when($data['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
                ->latest('id')->paginate(50)
        );
    }

    /** POST /transfers/{transfer}/{action} — accept | reject | ship (seller) · receive | cancel (buyer) */
    public function act(Request $request, TransferRequest $transfer, string $action, TransferFlow $flow): TransferResource
    {
        $seller = in_array($action, ['accept', 'reject', 'ship'], true);
        $this->authorize($seller ? 'actAsSeller' : 'actAsBuyer', $transfer);
        $user = $request->user();

        $result = match ($action) {
            'accept' => $flow->accept($user, $transfer),
            'reject' => $flow->reject($user, $transfer, $request->validate(['note' => ['nullable', 'string', 'max:500']])['note'] ?? null),
            'ship' => $flow->ship($user, $transfer),
            'receive' => $flow->receive($user, $transfer),
            'cancel' => $flow->cancel($user, $transfer),
        };

        return new TransferResource($result->load(['offer.batch.medicine', 'fromPharmacy', 'toPharmacy']));
    }
}
