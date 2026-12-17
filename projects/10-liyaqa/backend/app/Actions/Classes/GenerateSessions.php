<?php

namespace App\Actions\Classes;

use App\Models\ClassSession;
use App\Models\GymClass;
use App\Support\Clock;
use Carbon\CarbonImmutable;

/** Materialise weekly classes into dated sessions for the next N days (idempotent: unique class+start). */
class GenerateSessions
{
    public function handle(int $days = 14, ?string $fromDate = null, ?GymClass $only = null): int
    {
        $from = CarbonImmutable::parse($fromDate ?? Clock::today(), Clock::TZ)->startOfDay();
        $classes = $only ? collect([$only]) : GymClass::query()->where('is_active', true)->get();
        $created = 0;

        foreach ($classes as $class) {
            for ($i = 0; $i < $days; $i++) {
                $day = $from->addDays($i);
                if ($day->dayOfWeek !== $class->weekday) {
                    continue;
                }
                $start = CarbonImmutable::parse($day->toDateString().' '.$class->start_time, Clock::TZ)->utc();
                $session = ClassSession::query()->firstOrCreate(
                    ['gym_class_id' => $class->id, 'starts_at' => $start],
                    ['ends_at' => $start->addMinutes($class->duration_minutes), 'capacity' => $class->capacity],
                );
                $created += $session->wasRecentlyCreated ? 1 : 0;
            }
        }

        return $created;
    }
}
