<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Circle;
use App\Models\PageProgress;
use App\Models\Recitation;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CircleController extends Controller
{
    /**
     * The teacher's circle(s) with every active student and today's state:
     * attendance mark, last recitation, memorized / due / weak page counts.
     */
    public function show(Request $request): JsonResponse
    {
        $teacher = $request->user();
        $today = today('Asia/Gaza')->toDateString();
        $circles = Circle::query()->where('teacher_id', $teacher->id)->where('is_active', true)->with('center')->orderBy('name')->get();
        $students = Student::query()->whereIn('circle_id', $circles->pluck('id'))->where('is_active', true)->with('plan')->orderBy('name')->get();
        $ids = $students->pluck('id');

        $attendance = Attendance::query()->whereIn('student_id', $ids)->whereDate('date', $today)->pluck('status', 'student_id');
        $lastRec = Recitation::query()->whereIn('id', Recitation::query()->whereIn('student_id', $ids)->selectRaw('max(id)')->groupBy('student_id'))
            ->with(['fromSurah', 'toSurah'])->get()->keyBy('student_id');
        $counts = PageProgress::query()->whereIn('student_id', $ids)
            ->selectRaw("student_id, count(*) as memorized, sum(case when due_on <= ? then 1 else 0 end) as due, sum(case when status = 'weak' then 1 else 0 end) as weak", [$today])
            ->groupBy('student_id')->get()->keyBy('student_id');

        return response()->json([
            'date' => $today,
            'circles' => $circles->map(fn (Circle $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'center' => $c->center?->name,
                'starts_at' => $c->starts_at ? substr($c->starts_at, 0, 5) : null,
                'ends_at' => $c->ends_at ? substr($c->ends_at, 0, 5) : null,
                'days' => $c->days ?? [],
                'students' => $students->where('circle_id', $c->id)->values()->map(fn (Student $s) => [
                    'id' => $s->id,
                    'name' => $s->name,
                    'level' => $s->level->value,
                    'level_label' => $s->level->label(),
                    'daily_review_pages' => $s->plan?->daily_review_pages,
                    'today_attendance' => ($a = $attendance->get($s->id)) ? (is_string($a) ? $a : $a->value) : null,
                    'last_recitation' => ($r = $lastRec->get($s->id)) ? [
                        'recited_on' => $r->recited_on->toDateString(), 'range_label' => $r->rangeLabel(), 'grade' => $r->grade, 'type' => $r->type->value,
                    ] : null,
                    'pages' => [
                        'memorized' => (int) ($counts->get($s->id)->memorized ?? 0),
                        'due' => (int) ($counts->get($s->id)->due ?? 0),
                        'weak' => (int) ($counts->get($s->id)->weak ?? 0),
                    ],
                ])->all(),
            ])->all(),
        ]);
    }
}
