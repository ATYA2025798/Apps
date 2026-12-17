<?php

namespace App\Http\Resources;

use App\Models\Area;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Area */
class AreaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'governorate' => $this->governorate,
            'name' => $this->name,
            'center' => $this->center_lat !== null ? ['lat' => $this->center_lat, 'lng' => $this->center_lng] : null,
            'polygon' => $this->polygon,
            'buildings_count' => $this->whenCounted('buildings'),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
