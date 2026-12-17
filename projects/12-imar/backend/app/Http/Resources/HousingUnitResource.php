<?php

namespace App\Http\Resources;

use App\Models\HousingUnit;
use App\Support\OwnerId;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The plain owner ID never leaves the server after it was submitted: the app gets a masked form.
 *
 * @mixin HousingUnit
 */
class HousingUnitResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $latest = $this->relationLoaded('latestAssessment') ? $this->latestAssessment : null;

        return [
            'id' => $this->id,
            'client_uuid' => $this->client_uuid,
            'building_id' => $this->building_id,
            'floor' => $this->floor,
            'unit_number' => $this->unit_number,
            'area_m2' => $this->area_m2,
            'rooms' => $this->rooms,
            'owner_name' => $this->owner_name,
            'owner_national_id_masked' => OwnerId::mask($this->owner_national_id),
            'owner_phone' => $this->owner_phone,
            'household_size' => $this->household_size,
            'vulnerabilities' => $this->vulnerabilities ?? [],
            'assessment' => $latest ? [
                'client_uuid' => $latest->client_uuid,
                'status' => $latest->status->value,
                'damage_level' => $latest->damage_level->value,
                'version' => $latest->version,
            ] : null,
            'case' => $this->whenLoaded('case', fn () => $this->case ? ['file_number' => $this->case->file_number, 'stage' => $this->case->stage->value] : null),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
