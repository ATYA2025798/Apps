<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/** Dates are stored in UTC and shown / grouped in Asia/Gaza. */
final class LocalTime
{
    public static function tz(): string
    {
        return (string) config('muwalledi.display_timezone', 'Asia/Gaza');
    }

    public static function today(): CarbonImmutable
    {
        return CarbonImmutable::now(self::tz())->startOfDay();
    }

    /** UTC bounds [start, end] of a Gaza calendar day given as Y-m-d. */
    public static function dayBounds(string $day): array
    {
        $start = CarbonImmutable::parse($day, self::tz())->startOfDay();

        return [$start->utc(), $start->endOfDay()->utc()];
    }

    public static function localDate(CarbonInterface $utc): string
    {
        return $utc->copy()->setTimezone(self::tz())->format('Y-m-d');
    }
}
