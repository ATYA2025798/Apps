<?php

namespace App\Domain\Queue;

use Carbon\CarbonImmutable;

/**
 * The unified queue (spec §3 "الطابور الموحد").
 *
 *  1. Tickets promoted by the receptionist ("تقديم للدور التالي") go first, oldest promotion first.
 *  2. Appointment holders are ordered by their appointment time. One who checked in more than
 *     `lateGraceMinutes` after the appointment time lost that priority and is ordered as a walk-in
 *     (by arrival time).
 *  3. Walk-ins are ordered by arrival time and merged in: after every N appointments one walk-in goes
 *     in; a walk-in also fills a gap — when the next appointment is not due before the current
 *     consultation would end (simulated clock: now + k × average visit).
 *
 * Pure function: same input → same order. The order is recomputed on every change, never stored.
 */
final class QueueOrder
{
    /**
     * @param  list<QueueEntry>  $waiting
     * @param  int  $appointmentsSinceWalkIn  appointment patients served today since the last walk-in (keeps N fair across calls)
     * @return list<int> ticket ids in serving order
     */
    public static function order(
        array $waiting,
        int $walkInEvery,
        int $lateGraceMinutes,
        int $avgVisitMinutes,
        CarbonImmutable $now,
        int $appointmentsSinceWalkIn = 0,
    ): array {
        $walkInEvery = max(1, $walkInEvery);
        $avgVisitMinutes = max(1, $avgVisitMinutes);

        $promoted = array_values(array_filter($waiting, fn (QueueEntry $e) => $e->promotedAt !== null));
        usort($promoted, fn (QueueEntry $a, QueueEntry $b) => [$a->promotedAt, $a->id] <=> [$b->promotedAt, $b->id]);

        $appointments = [];
        $walkIns = [];
        foreach ($waiting as $e) {
            if ($e->promotedAt !== null) {
                continue;
            }
            if ($e->hasAppointment() && ! self::isLate($e, $lateGraceMinutes)) {
                $appointments[] = $e;
            } else {
                $walkIns[] = $e;
            }
        }
        usort($appointments, fn (QueueEntry $a, QueueEntry $b) => [$a->appointmentAt, $a->checkedInAt, $a->id] <=> [$b->appointmentAt, $b->checkedInAt, $b->id]);
        usort($walkIns, fn (QueueEntry $a, QueueEntry $b) => [$a->checkedInAt, $a->id] <=> [$b->checkedInAt, $b->id]);

        $order = array_map(fn (QueueEntry $e) => $e->id, $promoted);
        $clock = $now->addMinutes(count($promoted) * $avgVisitMinutes);
        $sinceWalkIn = $appointmentsSinceWalkIn;
        $a = 0;
        $w = 0;
        while ($a < count($appointments) || $w < count($walkIns)) {
            $nextAppt = $appointments[$a] ?? null;
            $nextWalk = $walkIns[$w] ?? null;

            $takeWalkIn = $nextWalk !== null && (
                $nextAppt === null
                || $sinceWalkIn >= $walkInEvery
                || $nextAppt->appointmentAt->greaterThanOrEqualTo($clock->addMinutes($avgVisitMinutes)) // gap
            );

            if ($takeWalkIn) {
                $order[] = $nextWalk->id;
                $w++;
                $sinceWalkIn = 0;
            } else {
                $order[] = $nextAppt->id;
                $a++;
                $sinceWalkIn++;
            }
            $clock = $clock->addMinutes($avgVisitMinutes);
        }

        return $order;
    }

    public static function isLate(QueueEntry $e, int $lateGraceMinutes): bool
    {
        return $e->appointmentAt !== null && $e->checkedInAt->greaterThan($e->appointmentAt->addMinutes($lateGraceMinutes));
    }
}
