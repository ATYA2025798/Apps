<?php

namespace App\Http\Resources;

use App\Models\Assessment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Assessment */
class AssessmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'client_uuid' => $this->client_uuid,
            'housing_unit_id' => $this->housing_unit_id,
            'unit' => new HousingUnitResource($this->whenLoaded('unit')),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'version' => $this->version,
            'damage_level' => $this->damage_level->value,
            'habitable' => $this->habitable,
            'occupied' => $this->occupied,
            'damage_items' => $this->damage_items ?? (object) [],
            'notes' => $this->notes,
            'gps' => $this->gps_lat !== null ? ['lat' => $this->gps_lat, 'lng' => $this->gps_lng, 'accuracy' => $this->gps_accuracy] : null,
            'captured_at' => $this->captured_at?->toIso8601String(),
            'review_note' => $this->review_note,
            'estimated_cost' => $this->estimated_cost,
            'currency' => $this->currency,
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($i) => [
                'boq_item_id' => $i->boq_item_id, 'quantity' => $i->quantity, 'unit_price' => $i->unit_price, 'total' => $i->total,
            ])),
            'photos' => $this->whenLoaded('photos', fn () => $this->photos->map(fn ($p) => [
                'client_uuid' => $p->client_uuid, 'received_bytes' => $p->received_bytes, 'size' => $p->size_bytes, 'complete' => $p->isComplete(),
            ])),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
