<?php

namespace App\Domain\Schedule;

use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;

/** Expands a group's weekly schedule (ISO weekdays) into concrete session dates between start and end (inclusive). */
final class ScheduleExpander
{
    /**
     * @param  list<int|string>  $isoDays  1 = Monday … 7 = Sunday
     * @return list<string> Y-m-d dates
     */
    public static function dates(string $start, string $end, array $isoDays): array
    {
        $days = array_values(array_unique(array_filter(array_map('intval', $isoDays), fn ($d) => $d >= 1 && $d <= 7)));
        if ($days === [] || $end < $start) {
            return [];
        }
        $out = [];
        foreach (CarbonPeriod::create(CarbonImmutable::parse($start), CarbonImmutable::parse($end)) as $date) {
            if (in_array($date->isoWeekday(), $days, true)) {
                $out[] = $date->toDateString();
            }
        }

        return $out;
    }
}
