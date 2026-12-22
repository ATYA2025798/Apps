<?php

namespace App\Http\Resources;

use App\Models\Batch;
use App\Support\Clock;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Pharmacy staff only (own pharmacy): includes quantities and prices. Never used on public endpoints. */
/** @mixin Batch */
class BatchResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'medicine_id' => $this->medicine_id,
            'medicine' => $this->whenLoaded('medicine', fn () => $this->medicine?->displayName()),
            'batch_no' => $this->batch_no,
            'expiry_date' => $this->expiry_date->toDateString(),
            'expiry_band' => $this->band()->value,
            'days_to_expiry' => (int) Clock::today()->diffInDays($this->expiry_date, false),
            'quantity' => $this->quantity,
            'reserved_qty' => $this->reserved_qty,
            'available' => $this->available(),
            'purchase_price_minor' => $this->purchase_price_minor,
            'sale_price_minor' => $this->sale_price_minor,
            'supplier' => $this->supplier,
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted' => $this->deleted_at !== null,
        ];
    }
}
