<?php

namespace App\Domain\Matching;

use App\Domain\Compatibility\BloodCompatibility;
use App\Domain\Eligibility\Eligibility;
use App\Enums\BloodType;
use App\Models\BloodRequest;
use App\Models\Donor;
use App\Models\Hospital;
use App\Support\Geo;
use Illuminate\Support\Collection;

/**
 * Spec §3 matching: compatible blood type + available + waiting period over + within the donor's radius
 * (or the same city when either side has no coordinates). Sorted by distance, then by the oldest last donation.
 */
final class DonorMatcher
{
    /**
     * @return Collection<int, array{donor: Donor, distance_km: float|null}>
     */
    public function candidates(BloodRequest $request, ?int $limit = null, bool $excludeNotified = true): Collection
    {
        $hospital = $request->hospital;
        $types = array_map(fn (BloodType $t) => $t->value, BloodCompatibility::donorsFor($request->blood_type, $request->component));

        $donors = Donor::query()
            ->with(['confirmedDonations', 'user'])
            ->where('available', true)
            ->whereIn('blood_type', $types)
            ->whereHas('user', fn ($q) => $q->where('is_active', true))
            ->when($excludeNotified, fn ($q) => $q
                ->whereDoesntHave('responses', fn ($r) => $r->where('blood_request_id', $request->id))
                ->whereNotIn('id', $request->notifications()->select('donor_id')))
            ->get();

        $matches = $donors
            ->filter(fn (Donor $d) => Eligibility::isEligible($d))
            ->map(fn (Donor $d) => ['donor' => $d, 'distance_km' => self::reach($d, $hospital)])
            ->filter(fn (array $m) => $m['distance_km'] !== false)
            ->sort(function (array $a, array $b) {
                // nearest first; same-city matches without coordinates come after measured ones
                $da = $a['distance_km'] ?? PHP_FLOAT_MAX;
                $db = $b['distance_km'] ?? PHP_FLOAT_MAX;
                if ($da !== $db) {
                    return $da <=> $db;
                }
                // then the donor who donated longest ago (never donated = oldest)
                $la = $a['donor']->lastDonatedOn() ?? '0000-00-00';
                $lb = $b['donor']->lastDonatedOn() ?? '0000-00-00';

                return [$la, $a['donor']->id] <=> [$lb, $b['donor']->id];
            })
            ->values();

        return $limit === null ? $matches : $matches->take($limit)->values();
    }

    /**
     * Distance in km when the donor is within reach (null = same city, no coordinates), false when out of reach.
     */
    public static function reach(Donor $donor, Hospital $hospital): float|false|null
    {
        if ($donor->hasLocation() && $hospital->lat !== null && $hospital->lng !== null) {
            $km = round(Geo::distanceKm($donor->lat, $donor->lng, $hospital->lat, $hospital->lng), 1);

            return $km <= $donor->notify_radius_km ? $km : false;
        }

        return $donor->city === $hospital->city ? null : false;
    }
}
