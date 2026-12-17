<?php

namespace App\Http\Controllers\Api\Guardian;

use App\Enums\AttendanceStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\RecitationResource;
use App\Http\Resources\StudentResource;
use App\Models\Student;
use App\Queries\MushafMap;
use App\Queries\ReviewToday;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChildrenController extends Controller
{
    /** The parent's children with headline numbers. */
    public function index(Request $request, MushafMap $map): JsonResponse
    {
        $children = $request->user()->children()->where('is_active', true)->with(['circle.teacher', 'circle.center', 'plan'])->orderBy('name')->get();

        return response()->json(['data' => $children->map(function (Student $s) use ($map) {
            $m = $map->for($s);

            return (new StudentResource($s))->resolve() + ['totals' => $m['totals']];
        })->all()]);
    }

    /** One child's summary: map totals, today's wird, last 30 days attendance, latest recitations. */
    public function summary(Request $request, Student $student, MushafMap $map, ReviewToday $review): JsonResponse
    {
        $this->authorize('view', $student);
        abort_unless($student->parent_id === $request->user()->id, 403);
        $today = today('Asia/Gaza');
        $att = $student->attendances()->whereBetween('date', [$today->copy()->subDays(29)->toDateString(), $today->toDateString()])
            ->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');
        $m = $map->for($student);
        $last30 = $student->recitations()->whereBetween('recited_on', [$today->copy()->subDays(29)->toDateString(), $today->toDateString()]);

        return response()->json([
            'student' => (new StudentResource($student->load(['circle.teacher', 'circle.center', 'plan'])))->resolve(),
            'totals' => $m['totals'],
            'review_today' => $review->for($student),
            'last_30_days' => [
                'attendance' => collect(AttendanceStatus::cases())->mapWithKeys(fn ($s) => [$s->value => (int) ($att[$s->value] ?? 0)]),
                'new_pages' => (int) (clone $last30)->where('type', 'new')->sum('pages_count'),
                'avg_grade' => ($avg = (clone $last30)->avg('grade')) !== null ? round((float) $avg, 1) : null,
            ],
            'recent_recitations' => RecitationResource::collection(
                $student->recitations()->with(['fromSurah', 'toSurah', 'teacher'])->orderByDesc('recited_on')->orderByDesc('id')->limit(10)->get()
            )->resolve(),
        ]);
    }
}
