<?php

namespace App\Http\Resources;

use App\Models\Measurement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Measurement */
class MeasurementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'client_uuid' => $this->client_uuid,
            'measured_on' => $this->measured_on,
            'weight_kg' => (float) $this->weight_kg,
            'body_fat_pct' => $this->body_fat_pct === null ? null : (float) $this->body_fat_pct,
            'circumferences' => $this->circumferences ?? (object) [],
            'notes' => $this->notes,
            'trainer' => $this->trainer?->user?->name,
        ];
    }
}
