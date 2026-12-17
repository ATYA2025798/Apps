<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/** Business dates are local to the shop (Asia/Gaza); storage is UTC. */
final class Clock
{
    public const TZ = 'Asia/Gaza';

    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(self::TZ);
    }

    public static function today(): string
    {
        return self::now()->toDateString();
    }

    /** Local "Y-m-d" + "H:i" → UTC instant. */
    public static function at(string $date, string $time): CarbonImmutable
    {
        return CarbonImmutable::parse($date.' '.$time, self::TZ)->utc();
    }

    /** UTC instant → "Y-m-d H:i" in shop time. */
    public static function show(?\DateTimeInterface $at, string $format = 'Y-m-d H:i'): string
    {
        return $at ? CarbonImmutable::instance($at)->setTimezone(self::TZ)->format($format) : '—';
    }
}
