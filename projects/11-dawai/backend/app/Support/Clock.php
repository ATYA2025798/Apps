<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * "Today" as a calendar date in the pharmacy's time zone (config dawai.display_timezone, Asia/Gaza).
 * The app runs in UTC, so \App\Support\Clock::today() would still return yesterday between local midnight and ~02:00;
 * expiry dates are calendar dates, so every expiry rule must use this instead.
 * Returns a fresh UTC-midnight Carbon for the local date, so it compares directly with `date` casts.
 */
final class Clock
{
    public static function today(): Carbon
    {
        return Carbon::parse(now(config('dawai.display_timezone'))->toDateString(), 'UTC');
    }
}
