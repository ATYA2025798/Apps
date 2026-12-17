<?php

namespace App\Domain\Queue;

use App\Enums\TicketStatus;
use App\Models\Doctor;
use App\Models\QueueTicket;

/** Spec §3: estimated wait = (people before you) × average of this doctor's last 10 real visits. */
final class WaitEstimator
{
    public const SAMPLE = 10;

    /** Average of the last 10 finished visits (served_at → done_at), or the clinic default. */
    public static function avgVisitMinutes(Doctor $doctor): int
    {
        $durations = QueueTicket::query()
            ->where('doctor_id', $doctor->id)
            ->where('status', TicketStatus::Done)
            ->whereNotNull('served_at')->whereNotNull('done_at')
            ->latest('done_at')->limit(self::SAMPLE)
            ->get(['served_at', 'done_at'])
            ->map(fn (QueueTicket $t) => max(1, $t->served_at->diffInSeconds($t->done_at)) / 60)
            ->all();

        return self::average($durations, $doctor->clinic?->avg_visit_minutes ?? 12);
    }

    /** @param list<float|int> $minutes */
    public static function average(array $minutes, int $fallback): int
    {
        $minutes = array_slice($minutes, 0, self::SAMPLE);
        if ($minutes === []) {
            return max(1, $fallback);
        }

        return max(1, (int) round(array_sum($minutes) / count($minutes)));
    }

    public static function minutesFor(int $ahead, int $avgVisitMinutes): int
    {
        return max(0, $ahead) * $avgVisitMinutes;
    }
}
