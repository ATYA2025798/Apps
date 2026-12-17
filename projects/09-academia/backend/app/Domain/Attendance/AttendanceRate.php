<?php

namespace App\Domain\Attendance;

/** Attendance percentage = (present + late) / held sessions × 100, rounded to 2 decimals. 0 held sessions → 0. */
final class AttendanceRate
{
    public static function percent(int $attended, int $held): float
    {
        if ($held <= 0) {
            return 0.0;
        }

        return round(min($attended, $held) / $held * 100, 2);
    }
}
