<?php

namespace App\Actions\Duplicates;

use App\Enums\DuplicateReason;
use App\Enums\DuplicateStatus;
use App\Models\DuplicateFlag;
use App\Models\HousingUnit;
use App\Support\Geo;

/**
 * Spec §3 — on receipt of an assessment:
 *  • another unit with the same floor + unit number whose building lies within `imar.duplicate_radius_m` (15 m), or
 *  • another unit, in a different building, whose owner ID hash is the same
 * gets an open duplicate flag. A pair is flagged once; a dismissed pair is not re-opened.
 */
final class DetectDuplicates
{
    /** @return list<DuplicateFlag> flags created or already open for this unit */
    public function handle(HousingUnit $unit): array
    {
        $unit->loadMissing('building');
        $radius = (float) config('imar.duplicate_radius_m', 15);
        $candidates = [];

        // 1) Same floor/number nearby.
        [$minLat, $maxLat, $minLng, $maxLng] = Geo::box($unit->building->lat, $unit->building->lng, $radius);
        $near = HousingUnit::query()->with('building')
            ->whereKeyNot($unit->id)
            ->where('floor', $unit->floor)
            ->where('unit_number', $unit->unit_number)
            ->whereHas('building', fn ($b) => $b->whereBetween('lat', [$minLat, $maxLat])->whereBetween('lng', [$minLng, $maxLng]))
            ->get();
        foreach ($near as $other) {
            $d = Geo::distance($unit->building->lat, $unit->building->lng, $other->building->lat, $other->building->lng);
            if ($d <= $radius) {
                $candidates[$other->id] = ['distance' => true, 'owner' => false, 'meters' => round($d, 2)];
            }
        }

        // 2) Same owner ID in another building.
        if ($unit->owner_id_hash) {
            $same = HousingUnit::query()->with('building')
                ->whereKeyNot($unit->id)
                ->where('owner_id_hash', $unit->owner_id_hash)
                ->where('building_id', '!=', $unit->building_id)
                ->get();
            foreach ($same as $other) {
                $d = Geo::distance($unit->building->lat, $unit->building->lng, $other->building->lat, $other->building->lng);
                $candidates[$other->id] = ['distance' => $candidates[$other->id]['distance'] ?? false, 'owner' => true, 'meters' => round($d, 2)];
            }
        }

        $flags = [];
        foreach ($candidates as $otherId => $c) {
            $reason = $c['distance'] && $c['owner'] ? DuplicateReason::Both : ($c['owner'] ? DuplicateReason::OwnerId : DuplicateReason::Distance);
            [$a, $b] = $unit->id < $otherId ? [$unit->id, $otherId] : [$otherId, $unit->id];
            $flag = DuplicateFlag::query()->firstOrCreate(
                ['unit_a_id' => $a, 'unit_b_id' => $b],
                ['reason' => $reason, 'distance_m' => $c['meters'], 'status' => DuplicateStatus::Open],
            );
            if ($flag->status === DuplicateStatus::Open) {
                if (! $flag->wasRecentlyCreated && $flag->reason !== $reason && $reason === DuplicateReason::Both) {
                    $flag->update(['reason' => $reason]);
                }
                $flags[] = $flag;
            }
        }

        return $flags;
    }
}
