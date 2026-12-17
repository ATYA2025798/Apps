<?php

namespace App\Support;

final class Geo
{
    /** Great-circle distance in km (haversine). */
    public static function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * $r * asin(min(1.0, sqrt($a)));
    }

    /** Donor locations are stored approximately (2 decimals ≈ 1 km) for privacy. */
    public static function approximate(?float $coord): ?float
    {
        return $coord === null ? null : round($coord, 2);
    }
}
