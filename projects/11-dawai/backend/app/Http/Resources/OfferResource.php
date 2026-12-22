<?php

namespace App\Http\Resources;

use App\Models\ExchangeOffer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Exchange board row (network staff). Shows the offer price, never the seller's purchase price or full stock. */
/** @mixin ExchangeOffer */
class OfferResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $batch = $this->batch;

        return [
            'id' => $this->id,
            'mine' => (int) $this->pharmacy_id === (int) $request->user()?->pharmacy_id,
            'pharmacy' => ['id' => $this->pharmacy_id, 'name' => $this->pharmacy?->name, 'district' => $this->pharmacy?->district, 'phone' => $this->pharmacy?->phone],
            'medicine' => $batch?->medicine ? new MedicineResource($batch->medicine) : null,
            'batch_id' => $this->when((int) $this->pharmacy_id === (int) $request->user()?->pharmacy_id, $this->batch_id),
            'batch_no' => $batch?->batch_no,
            'expiry_date' => $batch?->expiry_date?->toDateString(),
            'quantity' => $this->quantity,
            'price_minor' => $this->price_minor,
            'reason' => $this->reason->value,
            'status' => $this->status->value,
            'expires_on' => $this->expires_on->toDateString(),
            'note' => $this->note,
            'distance_km' => $this->when($this->getAttribute('distance_km') !== null, fn () => $this->getAttribute('distance_km')),
            'pending_requests' => $this->when((int) $this->pharmacy_id === (int) $request->user()?->pharmacy_id,
                fn () => $this->pending_requests_count ?? $this->requests()->where('status', 'requested')->count()),
        ];
    }
}
