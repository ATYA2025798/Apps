<?php

namespace App\Queries;

use App\Enums\PageStatus;
use App\Models\PageProgress;
use App\Models\Student;
use App\Support\Quran\QuranIndex;
use Illuminate\Support\Carbon;

/** 604 cells (one per mushaf page) with the student's effective status, plus per-juz and overall counts. */
class MushafMap
{
    public const NONE = 'none';

    public function __construct(private QuranIndex $quran) {}

    /**
     * @return array{pages: list<array{page:int, juz:int, status:string, last_grade:int|null, due_on:string|null}>, juz: list<array{juz:int, memorized:int, review_due:int, weak:int, none:int, total:int}>, totals: array<string,int>}
     */
    public function for(Student $student, ?Carbon $today = null): array
    {
        $today ??= today('Asia/Gaza');
        $progress = PageProgress::query()->where('student_id', $student->id)->get()->keyBy('page');
        $pages = [];
        $juz = [];
        $totals = [PageStatus::Memorized->value => 0, PageStatus::ReviewDue->value => 0, PageStatus::Weak->value => 0, self::NONE => 0];
        foreach ($this->quran->pages() as $n => $meta) {
            /** @var PageProgress|null $row */
            $row = $progress->get($n);
            $status = $row ? $row->effectiveStatus($today)->value : self::NONE;
            $pages[] = [
                'page' => $n, 'juz' => $meta['juz'], 'status' => $status,
                'last_grade' => $row?->last_grade, 'due_on' => $row?->due_on?->toDateString(),
            ];
            $j = $meta['juz'];
            $juz[$j] ??= ['juz' => $j, PageStatus::Memorized->value => 0, PageStatus::ReviewDue->value => 0, PageStatus::Weak->value => 0, self::NONE => 0, 'total' => 0];
            $juz[$j][$status]++;
            $juz[$j]['total']++;
            $totals[$status]++;
        }

        return ['pages' => $pages, 'juz' => array_values($juz), 'totals' => $totals];
    }

    /** Compact form for the API: one status letter per page (m/d/w/-), 604 chars. */
    public static function compact(array $pages): string
    {
        return implode('', array_map(fn ($p) => match ($p['status']) {
            PageStatus::Memorized->value => 'm',
            PageStatus::ReviewDue->value => 'd',
            PageStatus::Weak->value => 'w',
            default => '-',
        }, $pages));
    }
}
