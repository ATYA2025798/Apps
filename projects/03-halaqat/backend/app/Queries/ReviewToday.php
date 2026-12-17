<?php

namespace App\Queries;

use App\Models\PageProgress;
use App\Models\Plan;
use App\Models\Student;
use App\Support\Quran\QuranIndex;
use Illuminate\Support\Carbon;

/**
 * Today's review wird (spec §3): the oldest due pages (due_on ≤ today, oldest first, weak first on ties),
 * up to the plan's daily_review_pages. Consecutive pages are grouped into ranges for display.
 */
class ReviewToday
{
    public function __construct(private QuranIndex $quran) {}

    /** @return array{date:string, limit:int, due_total:int, pages: list<array{page:int, status:string, due_on:string|null, last_grade:int|null, label:string}>, ranges: list<array{from:int, to:int, label:string}>} */
    public function for(Student $student, ?Carbon $today = null): array
    {
        $today ??= today('Asia/Gaza');
        $limit = $student->plan?->daily_review_pages ?? Plan::DEFAULT_REVIEW_PAGES;
        $base = PageProgress::query()->where('student_id', $student->id)->whereDate('due_on', '<=', $today->toDateString());
        $dueTotal = (clone $base)->count();
        $rows = $base
            ->orderBy('due_on')
            ->orderByRaw("CASE WHEN status = 'weak' THEN 0 ELSE 1 END")
            ->orderBy('page')
            ->limit($limit)
            ->get();

        $pages = $rows->map(fn (PageProgress $p) => [
            'page' => $p->page,
            'status' => $p->effectiveStatus($today)->value,
            'due_on' => $p->due_on?->toDateString(),
            'last_grade' => $p->last_grade,
            'label' => $this->quran->pageLabel($p->page),
        ])->sortBy('page')->values()->all();

        return [
            'date' => $today->toDateString(),
            'limit' => $limit,
            'due_total' => $dueTotal,
            'pages' => $pages,
            'ranges' => $this->ranges(array_column($pages, 'page')),
        ];
    }

    /**
     * @param  list<int>  $pages  sorted page numbers
     * @return list<array{from:int, to:int, label:string}>
     */
    public function ranges(array $pages): array
    {
        $out = [];
        foreach ($pages as $p) {
            $last = count($out) - 1;
            if ($last >= 0 && $out[$last]['to'] === $p - 1) {
                $out[$last]['to'] = $p;
            } else {
                $out[] = ['from' => $p, 'to' => $p];
            }
        }

        return array_map(fn ($r) => $r + ['label' => $this->quran->pageLabel($r['from']).' ('.($r['from'] === $r['to'] ? $r['from'] : $r['from'].'–'.$r['to']).')'], $out);
    }
}
