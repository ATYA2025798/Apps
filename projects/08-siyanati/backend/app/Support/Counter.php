<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** Gap-free sequences (ticket numbers per year). Must be called inside a transaction. */
final class Counter
{
    public static function next(string $key): int
    {
        DB::table('counters')->insertOrIgnore(['key' => $key, 'value' => 0]);
        $row = DB::table('counters')->where('key', $key)->lockForUpdate()->first();
        $value = (int) $row->value + 1;
        DB::table('counters')->where('key', $key)->update(['value' => $value]);

        return $value;
    }

    /** S-2026-00123 (year in shop time). */
    public static function ticketNumber(): string
    {
        $year = Clock::now()->year;

        return sprintf('S-%d-%05d', $year, self::next('tickets-'.$year));
    }
}
