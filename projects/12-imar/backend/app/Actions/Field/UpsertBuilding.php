<?php

namespace App\Actions\Field;

use App\Enums\BuildingType;
use App\Exceptions\BusinessRuleException;
use App\Models\Area;
use App\Models\Building;
use App\Models\User;

/** Engineers add buildings (with GPS) only in their assigned areas; idempotent by client_uuid. */
final class UpsertBuilding
{
    /** @return array{building: Building, created: bool} */
    public function handle(array $data, User $engineer): array
    {
        if (! empty($data['client_uuid']) && ($existing = Building::query()->firstWhere('client_uuid', $data['client_uuid']))) {
            return ['building' => $existing, 'created' => false];
        }
        $area = Area::query()->findOrFail($data['area_id']);
        if (! $engineer->isAdmin() && ! $engineer->worksIn($area->id)) {
            throw new BusinessRuleException(__('imar.errors.area_not_assigned'), 'area_id');
        }

        $building = Building::query()->create([
            'client_uuid' => $data['client_uuid'] ?? null,
            'code' => self::nextCode($area),
            'area_id' => $area->id,
            'lat' => $data['lat'],
            'lng' => $data['lng'],
            'landmark' => $data['landmark'] ?? null,
            'floors_count' => $data['floors_count'] ?? 1,
            'type' => $data['type'] ?? BuildingType::Residential->value,
            'structural_damage' => $data['structural_damage'] ?? null,
            'created_by' => $engineer->id,
        ]);

        return ['building' => $building, 'created' => true];
    }

    /** AREA-0001, AREA-0002 … per area (soft-deleted ones included so codes are never reused). */
    public static function nextCode(Area $area): string
    {
        $last = Building::withTrashed()->where('area_id', $area->id)->where('code', 'like', $area->code.'-%')->orderByDesc('id')->value('code');
        $n = $last ? ((int) substr($last, strlen($area->code) + 1)) + 1 : 1;

        return $area->code.'-'.str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }
}
