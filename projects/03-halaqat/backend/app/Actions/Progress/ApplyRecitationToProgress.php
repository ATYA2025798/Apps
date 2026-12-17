<?php

namespace App\Actions\Progress;

use App\Models\PageProgress;
use App\Models\Recitation;
use App\Support\Quran\ReviewSchedule;

/**
 * Review engine: every page covered by a recitation gets last grade/date, a new due date and a status.
 * Older recitations synced late (offline) never overwrite a newer result for the same page.
 */
class ApplyRecitationToProgress
{
    public function handle(Recitation $recitation): int
    {
        $grade = $recitation->grade;
        $date = $recitation->recited_on->copy()->startOfDay();
        $status = ReviewSchedule::statusFor($grade);
        $due = $date->copy()->addDays(ReviewSchedule::intervalDays($grade));
        $touched = 0;

        $existing = PageProgress::query()
            ->where('student_id', $recitation->student_id)
            ->whereBetween('page', [$recitation->from_page, $recitation->to_page])
            ->get()->keyBy('page');

        for ($page = $recitation->from_page; $page <= $recitation->to_page; $page++) {
            /** @var PageProgress|null $row */
            $row = $existing->get($page);
            if ($row && $row->last_recited_on && $row->last_recited_on->gt($date)) {
                $row->increment('times_recited');

                continue; // a newer result already exists
            }
            PageProgress::query()->updateOrCreate(
                ['student_id' => $recitation->student_id, 'page' => $page],
                [
                    'status' => $status,
                    'last_grade' => $grade,
                    'last_recited_on' => $date->toDateString(),
                    'due_on' => $due->toDateString(),
                    'times_recited' => ($row?->times_recited ?? 0) + 1,
                ],
            );
            $touched++;
        }

        return $touched;
    }
}
