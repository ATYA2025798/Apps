<?php

namespace App\Support;

final class Geo
{
    private const EARTH_RADIUS_M = 6371000.0;

    /** Great-circle distance in metres (haversine). */
    public static function distance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * self::EARTH_RADIUS_M * asin(min(1.0, sqrt($a)));
    }

    /**
     * Bounding box around a point (to pre-filter candidates with an index before the exact distance).
     *
     * @return array{0: float, 1: float, 2: float, 3: float} minLat, maxLat, minLng, maxLng
     */
    public static function box(float $lat, float $lng, float $metres): array
    {
        $dLat = rad2deg($metres / self::EARTH_RADIUS_M);
        $dLng = rad2deg($metres / (self::EARTH_RADIUS_M * max(0.01, cos(deg2rad($lat)))));

        return [$lat - $dLat, $lat + $dLat, $lng - $dLng, $lng + $dLng];
    }

    /** Ray casting: is the point inside the polygon [[lat,lng], …]? */
    public static function inPolygon(float $lat, float $lng, array $polygon): bool
    {
        $inside = false;
        $n = count($polygon);
        for ($i = 0, $j = $n - 1; $i < $n; $j = $i++) {
            [$yi, $xi] = $polygon[$i];
            [$yj, $xj] = $polygon[$j];
            if ((($yi > $lat) !== ($yj > $lat)) && ($lng < ($xj - $xi) * ($lat - $yi) / (($yj - $yi) ?: 1e-12) + $xi)) {
                $inside = ! $inside;
            }
        }

        return $inside;
    }
}
