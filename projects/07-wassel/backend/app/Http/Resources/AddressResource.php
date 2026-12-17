<?php

namespace App\Http\Resources;

use App\Models\Address;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Address */
class AddressResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'description' => $this->description,
            'zone_id' => $this->zone_id,
            'zone' => $this->zone?->name,
            'lat' => $this->lat,
            'lng' => $this->lng,
            'maps_url' => $this->mapsUrl(),
            'uses_count' => $this->uses_count,
            'last_used_at' => $this->last_used_at?->toIso8601String(),
        ];
    }
}
