<?php

namespace App\Http\Resources;

use App\Models\TransferRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TransferRequest */
class TransferResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $mine = (int) $request->user()?->pharmacy_id;
        $batch = $this->offer?->batch;

        return [
            'id' => $this->id,
            'offer_id' => $this->offer_id,
            'direction' => $mine === (int) $this->from_pharmacy_id ? 'outgoing' : 'incoming',
            'from_pharmacy' => ['id' => $this->from_pharmacy_id, 'name' => $this->fromPharmacy?->name, 'phone' => $this->fromPharmacy?->phone],
            'to_pharmacy' => ['id' => $this->to_pharmacy_id, 'name' => $this->toPharmacy?->name, 'phone' => $this->toPharmacy?->phone],
            'medicine' => $batch?->medicine?->displayName(),
            'medicine_id' => $batch?->medicine_id,
            'batch_no' => $batch?->batch_no,
            'expiry_date' => $batch?->expiry_date?->toDateString(),
            'quantity' => $this->quantity,
            'price_minor' => $this->offer?->price_minor,
            'status' => $this->status->value,
            'note' => $this->note,
            'received_batch_id' => $this->received_batch_id,
            'created_at' => $this->created_at?->toIso8601String(),
            'accepted_at' => $this->accepted_at?->toIso8601String(),
            'shipped_at' => $this->shipped_at?->toIso8601String(),
            'received_at' => $this->received_at?->toIso8601String(),
        ];
    }
}
