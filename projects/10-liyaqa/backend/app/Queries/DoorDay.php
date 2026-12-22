<?php

namespace App\Queries;

use App\Domain\OpeningHours;
use App\Enums\CheckInResult;
use App\Models\CheckIn;
use App\Models\Section;
use App\Support\Clock;

/** Today at the door, hour by hour, beside what the same weekday usually looks like. */
final class DoorDay
{
    private const int WEEKS = 4;

    /** @return list<array{id: int, n: int, denied: int, usual: float, now: bool, ahead: bool}> */
    public static function hours(): array
    {
        $today = Clock::today();
        $now = Clock::now()->hour;
        $visits = GymStats::checkInsByHour($today);
        $denied = array_fill(0, 24, 0);
        CheckIn::query()->where('result', CheckInResult::Denied->value)->whereBetween('checked_at', Clock::dayRange($today))
            ->pluck('checked_at')->each(function ($at) use (&$denied) {
                $denied[Clock::local($at)->hour]++;
            });
        $usual = self::usual($today);
        [$from, $to] = self::span($visits, $denied);

        return array_map(fn (int $h) => [
            'id' => $h, 'n' => $visits[$h], 'denied' => $denied[$h], 'usual' => $usual[$h], 'now' => $h === $now, 'ahead' => $h > $now,
        ], range($from, $to));
    }

    /** Average visits an hour on this weekday, over the past weeks that had any visit at all. @return array<int, float> */
    private static function usual(string $today): array
    {
        $sum = array_fill(0, 24, 0);
        $days = 0;
        for ($w = 1; $w <= self::WEEKS; $w++) {
            $day = GymStats::checkInsByHour(Clock::addDays($today, -7 * $w));
            if (array_sum($day) === 0) {
                continue;
            }
            $days++;
            foreach ($day as $h => $n) {
                $sum[$h] += $n;
            }
        }

        return array_map(fn (int $n) => $days ? round($n / $days, 1) : 0.0, $sum);
    }

    /** First and last hour on the rack: the opening hours of today, stretched by anybody who came outside them. @return array{0: int, 1: int} */
    private static function span(array $visits, array $denied): array
    {
        $day = OpeningHours::DAYS[Clock::now()->dayOfWeek];
        $from = [];
        $to = [];
        foreach (Section::query()->where('is_active', true)->get() as $section) {
            foreach ($section->hours()->hours[$day] ?? [] as [$open, $close]) {
                $from[] = (int) $open;
                $to[] = (int) $close - (str_ends_with($close, ':00') ? 1 : 0);
            }
        }
        foreach (array_keys(array_filter(array_map(fn ($a, $b) => $a + $b, $visits, $denied))) as $h) {
            $from[] = $to[] = $h;
        }

        return $from ? [min($from), max(max($to), min($from) + 5)] : [6, 22];
    }
}
