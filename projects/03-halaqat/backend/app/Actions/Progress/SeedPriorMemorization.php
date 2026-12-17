<?php

namespace App\Actions\Progress;

use App\Enums\Direction;
use App\Enums\PageStatus;
use App\Models\PageProgress;
use App\Models\Student;
use App\Support\Quran\QuranIndex;
use Illuminate\Support\Carbon;

/**
 * Marks the pages a student memorized before joining as "memorized" (no grade yet), in the plan direction:
 * from_nas → the last N pages (604 backwards), from_baqarah → the first N pages.
 * Due dates are spread over the next 14 days so the first review wird is not the whole Quran at once.
 * Pages that already have recitation history are left untouched.
 */
class SeedPriorMemorization
{
    public function handle(Student $student, ?Carbon $from = null): int
    {
        $n = min(max(0, $student->prior_pages), QuranIndex::TOTAL_PAGES);
        if ($n === 0) {
            return 0;
        }
        $direction = $student->plan?->direction ?? Direction::FromNas;
        $pages = $direction === Direction::FromNas
            ? range(QuranIndex::TOTAL_PAGES - $n + 1, QuranIndex::TOTAL_PAGES)
            : range(1, $n);
        $start = ($from ?? $student->joined_on ?? today('Asia/Gaza'))->copy()->startOfDay();
        $existing = PageProgress::query()->where('student_id', $student->id)->pluck('page')->flip();
        $rows = [];
        $now = now();
        foreach ($pages as $i => $page) {
            if ($existing->has($page)) {
                continue;
            }
            $rows[] = [
                'student_id' => $student->id, 'page' => $page, 'status' => PageStatus::Memorized->value,
                'last_grade' => null, 'last_recited_on' => null,
                'due_on' => $start->copy()->addDays(1 + ($i % 14))->toDateString(),
                'times_recited' => 0, 'created_at' => $now, 'updated_at' => $now,
            ];
        }
        foreach (array_chunk($rows, 200) as $chunk) {
            PageProgress::query()->insert($chunk);
        }

        return count($rows);
    }
}
