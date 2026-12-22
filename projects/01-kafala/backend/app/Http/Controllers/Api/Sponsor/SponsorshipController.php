<?php

namespace App\Http\Controllers\Api\Sponsor;

use App\Enums\DeliveryStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\SponsorSponsorshipResource;
use App\Models\Sponsorship;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class SponsorshipController extends Controller
{
    use Concerns;

    public function index(Request $request): AnonymousResourceCollection
    {
        $sponsorships = $this->sponsor($request)->sponsorships()->with('orphan')
            ->withCount(['deliveries as approved_deliveries_count' => fn ($q) => $q->where('status', DeliveryStatus::Approved)])
            ->withCount(['deliveries as unwatched_deliveries_count' => fn ($q) => $q->where('status', DeliveryStatus::Approved)
                ->whereDoesntHave('shareLink', fn ($link) => $link->whereNotNull('first_viewed_at'))])
            ->withMax(['deliveries as last_delivery_at' => fn ($q) => $q->where('status', DeliveryStatus::Approved)], 'delivered_at')
            ->orderByDesc('id')->get();

        return SponsorSponsorshipResource::collection($sponsorships);
    }

    public function show(Sponsorship $sponsorship): SponsorSponsorshipResource
    {
        Gate::authorize('view', $sponsorship);

        return new SponsorSponsorshipResource($sponsorship->load('orphan'));
    }
}
