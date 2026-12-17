<?php

namespace App\Queries;

use App\Enums\AttendanceStatus;
use App\Enums\RecitationType;
use App\Models\Circle;
use App\Models\PageProgress;
use App\Models\Student;
use Illuminate\Support\Carbon;

/** Per-student summary of one circle for a period (dashboard "Reports" page + PDF). */
class CircleReport
{
    /**
     * @return array{circle: Circle, from: string, to: string, rows: list<array<string, mixed>>, totals: array<string, int|float|null>}
     */
    public function build(Circle $circle, Carbon $from, Carbon $to): array
    {
        $students = Student::query()->where('circle_id', $circle->id)->orderBy('name')->get();
        $range = [$from->toDateString(), $to->toDateString()];
        $rows = [];
        foreach ($students as $s) {
            $att = $s->attendances()->whereBetween('date', $range)->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');
            $rec = $s->recitations()->whereBetween('recited_on', $range);
            $rows[] = [
                'student_id' => $s->id,
                'name' => $s->name,
                'present' => (int) ($att[AttendanceStatus::Present->value] ?? 0) + (int) ($att[AttendanceStatus::Late->value] ?? 0),
                'absent' => (int) ($att[AttendanceStatus::Absent->value] ?? 0),
                'recitations' => (clone $rec)->count(),
                'new_pages' => (int) (clone $rec)->where('type', RecitationType::NewMemorization->value)->sum('pages_count'),
                'review_pages' => (int) (clone $rec)->where('type', '!=', RecitationType::NewMemorization->value)->sum('pages_count'),
                'avg_grade' => ($avg = (clone $rec)->avg('grade')) !== null ? round((float) $avg, 1) : null,
                'memorized' => PageProgress::query()->where('student_id', $s->id)->count(),
                'weak' => PageProgress::query()->where('student_id', $s->id)->where('status', 'weak')->count(),
            ];
        }
        $grades = array_filter(array_column($rows, 'avg_grade'), fn ($g) => $g !== null);

        return [
            'circle' => $circle->load(['teacher', 'center']),
            'from' => $range[0],
            'to' => $range[1],
            'rows' => $rows,
            'totals' => [
                'students' => count($rows),
                'present' => array_sum(array_column($rows, 'present')),
                'absent' => array_sum(array_column($rows, 'absent')),
                'recitations' => array_sum(array_column($rows, 'recitations')),
                'new_pages' => array_sum(array_column($rows, 'new_pages')),
                'review_pages' => array_sum(array_column($rows, 'review_pages')),
                'avg_grade' => $grades ? round(array_sum($grades) / count($grades), 1) : null,
            ],
        ];
    }
}
