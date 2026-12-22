<?php

namespace App\Http\Resources;

use App\Models\Sponsorship;
use App\Support\OrphanPrivacy;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Sponsor view: orphan data passes through OrphanPrivacy (privacy_level). @mixin Sponsorship */
class SponsorSponsorshipResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'amount_minor' => $this->amount_minor,
            'currency' => $this->currency->value,
            'amount' => $this->formattedAmount(),
            'frequency' => $this->frequency->value,
            'frequency_label' => $this->frequency->label(),
            'share_percent' => $this->share_percent,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'start_date' => $this->start_date->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'orphan' => OrphanPrivacy::forSponsor($this->orphan),
            'approved_deliveries_count' => $this->whenCounted('approved_deliveries_count', fn () => $this->approved_deliveries_count),
            'unwatched_deliveries_count' => $this->whenCounted('unwatched_deliveries_count', fn () => $this->unwatched_deliveries_count),
            'last_delivery_at' => $this->when(isset($this->last_delivery_at), fn () => $this->last_delivery_at),
        ];
    }
}
