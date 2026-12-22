<?php

namespace App\Domain\Booking;

use App\Enums\AppointmentStatus;
use App\Enums\ExceptionType;
use App\Enums\Weekday;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\ScheduleException;
use App\Support\Clock;
use Carbon\CarbonImmutable;

/**
 * Bookable slots of a doctor on a date: weekly schedule blocks, adjusted by that date's exception
 * (day off → none; delay → the day starts later; custom hours → replace the blocks), minus slots
 * already held by an active appointment, minus past slots, within the clinic's booking window.
 */
class SlotFinder
{
    /** @return list<array{time: string, available: bool}> */
    public function slots(Doctor $doctor, string $date, ?CarbonImmutable $now = null): array
    {
        $now ??= Clock::now();
        $day = CarbonImmutable::parse($date, Clock::TZ)->startOfDay();
        $today = $now->setTimezone(Clock::TZ)->startOfDay();
        $window = $doctor->clinic?->booking_days_ahead ?? 14;
        if (! $doctor->is_active || $day->lessThan($today) || $day->greaterThan($today->addDays($window))) {
            return [];
        }

        $exception = ScheduleException::query()->where('doctor_id', $doctor->id)->where('date', $day->toDateString())->first();
        if ($exception?->type === ExceptionType::DayOff) {
            return [];
        }

        $blocks = $doctor->schedules()->where('weekday', Weekday::fromDate($day)->value)->orderBy('starts_at')->get()
            ->map(fn ($s) => ['from' => $s->starts_at, 'to' => $s->ends_at, 'len' => $s->slot_minutes])->all();
        if ($exception?->type === ExceptionType::CustomHours && $exception->starts_at && $exception->ends_at) {
            $blocks = [['from' => $exception->starts_at, 'to' => $exception->ends_at, 'len' => $blocks[0]['len'] ?? 15]];
        }
        $delay = $exception?->type === ExceptionType::Delay ? (int) $exception->delay_minutes : 0;

        $taken = Appointment::query()->where('doctor_id', $doctor->id)->where('date', $day->toDateString())
            ->whereIn('status', AppointmentStatus::active())->pluck('time')->flip();

        $out = [];
        foreach ($blocks as $b) {
            $len = max(5, (int) $b['len']);
            $cursor = CarbonImmutable::parse($day->toDateString().' '.$b['from'], Clock::TZ);
            $end = CarbonImmutable::parse($day->toDateString().' '.$b['to'], Clock::TZ);
            // A delay pushes the first bookable slot to (start + delay), aligned to the slot grid.
            $firstAllowed = $cursor->addMinutes($delay);
            for (; $cursor->addMinutes($len)->lessThanOrEqualTo($end); $cursor = $cursor->addMinutes($len)) {
                if ($cursor->lessThan($firstAllowed)) {
                    continue;
                }
                $time = $cursor->format('H:i');
                $out[$time] = [
                    'time' => $time,
                    'available' => ! isset($taken[$time]) && $cursor->greaterThan($now),
                ];
            }
        }
        ksort($out);

        return array_values($out);
    }

    public function isAvailable(Doctor $doctor, string $date, string $time, ?CarbonImmutable $now = null): bool
    {
        foreach ($this->slots($doctor, $date, $now) as $slot) {
            if ($slot['time'] === $time) {
                return $slot['available'];
            }
        }

        return false;
    }

    /** Total walk-in capacity of a doctor on a date (0 = not working). */
    public function walkInCapacity(Doctor $doctor, string $date): int
    {
        $day = CarbonImmutable::parse($date, Clock::TZ);
        $exception = ScheduleException::query()->where('doctor_id', $doctor->id)->where('date', $day->toDateString())->first();
        if ($exception?->type === ExceptionType::DayOff) {
            return 0;
        }

        $capacity = (int) $doctor->schedules()->where('weekday', Weekday::fromDate($day)->value)->sum('walk_in_capacity');
        if ($capacity === 0 && $exception?->type === ExceptionType::CustomHours) {
            // Special hours on a day that is normally off: the doctor works, so take the capacity of a usual day.
            return (int) $doctor->schedules()->get()->groupBy(fn ($s) => $s->weekday->value)->map(fn ($day) => $day->sum('walk_in_capacity'))->max();
        }

        return $capacity;
    }
}
