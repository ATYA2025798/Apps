<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/** Gym-local time helpers. Instants are stored in UTC; membership dates are Asia/Gaza calendar dates. */
final class Clock
{
    public const TZ = 'Asia/Gaza';

    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(self::TZ);
    }

    public static function local(CarbonInterface $instant): CarbonImmutable
    {
        return CarbonImmutable::instance($instant)->setTimezone(self::TZ);
    }

    /** Local calendar date (Y-m-d) of an instant; defaults to now. */
    public static function today(?CarbonInterface $instant = null): string
    {
        return self::local($instant ?? CarbonImmutable::now())->toDateString();
    }

    /** UTC instant range covering one local calendar day. @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    public static function dayRange(string $date): array
    {
        $start = CarbonImmutable::parse($date, self::TZ)->startOfDay();

        return [$start->utc(), $start->endOfDay()->utc()];
    }

    /** Whole days between two Y-m-d dates (b − a). */
    public static function daysBetween(string $a, string $b): int
    {
        return (int) CarbonImmutable::parse($a, 'UTC')->diffInDays(CarbonImmutable::parse($b, 'UTC'), false);
    }

    public static function addDays(string $date, int $days): string
    {
        return CarbonImmutable::parse($date, 'UTC')->addDays($days)->toDateString();
    }
}
