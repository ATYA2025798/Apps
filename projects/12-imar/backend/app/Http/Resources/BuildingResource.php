<?php

namespace App\Http\Resources;

use App\Models\Building;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Building */
class BuildingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'client_uuid' => $this->client_uuid,
            'code' => $this->code,
            'area_id' => $this->area_id,
            'lat' => $this->lat,
            'lng' => $this->lng,
            'landmark' => $this->landmark,
            'floors_count' => $this->floors_count,
            'type' => $this->type->value,
            'structural_damage' => $this->structural_damage?->value,
            'units' => HousingUnitResource::collection($this->whenLoaded('units')),
            'deleted' => $this->deleted_at !== null,
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
