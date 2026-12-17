<?php

namespace App\Http\Resources;

use App\Models\Dispense;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Dispense */
class DispenseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'client_uuid' => $this->client_uuid,
            'total_minor' => $this->total_minor,
            'currency' => $this->currency->value,
            'payment_method' => $this->payment_method->value,
            'with_prescription' => $this->with_prescription,
            'created_offline' => $this->created_offline,
            'has_conflict' => $this->has_conflict,
            'dispensed_at' => $this->dispensed_at->toIso8601String(),
            'pharmacist' => $this->whenLoaded('pharmacist', fn () => $this->pharmacist?->name),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($i) => [
                'medicine_id' => $i->medicine_id,
                'medicine' => $i->medicine?->displayName(),
                'batch_id' => $i->batch_id,
                'batch_no' => $i->batch?->batch_no,
                'expiry_date' => $i->batch?->expiry_date?->toDateString(),
                'quantity' => $i->quantity,
                'unit_price_minor' => $i->unit_price_minor,
                'line_total_minor' => $i->line_total_minor,
            ])->values()),
            'conflicts' => $this->whenLoaded('conflicts', fn () => $this->conflicts->map(fn ($c) => [
                'id' => $c->id, 'medicine_id' => $c->medicine_id, 'kind' => $c->kind->value,
                'requested_qty' => $c->requested_qty, 'fulfilled_qty' => $c->fulfilled_qty, 'resolved' => $c->resolved_at !== null,
            ])->values()),
        ];
    }
}
