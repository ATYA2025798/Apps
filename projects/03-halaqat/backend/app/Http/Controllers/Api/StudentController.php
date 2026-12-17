<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AttendanceResource;
use App\Http\Resources\RecitationResource;
use App\Http\Resources\StudentResource;
use App\Models\Student;
use App\Queries\MushafMap;
use App\Queries\ReviewToday;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Student views shared by teacher, parent and staff; every action is authorized with StudentPolicy::view. */
class StudentController extends Controller
{
    public function show(Request $request, Student $student): StudentResource
    {
        $this->authorize('view', $student);

        return new StudentResource($student->load(['circle.teacher', 'circle.center', 'parent', 'plan']));
    }

    /** 604 page statuses (memorized | review_due | weak | none), per-juz counts and a compact 604-char string. */
    public function mushafMap(Request $request, Student $student, MushafMap $map): JsonResponse
    {
        $this->authorize('view', $student);
        $m = $map->for($student);

        return response()->json([
            'student_id' => $student->id,
            'date' => today('Asia/Gaza')->toDateString(),
            'totals' => $m['totals'],
            'juz' => $m['juz'],
            'compact' => MushafMap::compact($m['pages']),
            'pages' => $m['pages'],
        ]);
    }

    /** Today's review wird: oldest due pages up to the plan limit, grouped into ranges. */
    public function reviewToday(Request $request, Student $student, ReviewToday $review): JsonResponse
    {
        $this->authorize('view', $student);

        return response()->json(['student_id' => $student->id] + $review->for($student->load('plan')));
    }

    public function recitations(Request $request, Student $student): AnonymousResourceCollection
    {
        $this->authorize('view', $student);
        $request->validate(['updated_since' => ['nullable', 'date'], 'per_page' => ['nullable', 'integer', 'between:1,200']]);

        return RecitationResource::collection(
            $student->recitations()->with(['fromSurah', 'toSurah', 'teacher'])
                ->when($request->filled('updated_since'), fn ($q) => $q->where('updated_at', '>', $request->date('updated_since')))
                ->orderByDesc('recited_on')->orderByDesc('id')->paginate($request->integer('per_page', 30))
        );
    }

    public function attendance(Request $request, Student $student): AnonymousResourceCollection
    {
        $this->authorize('view', $student);
        $request->validate(['updated_since' => ['nullable', 'date'], 'per_page' => ['nullable', 'integer', 'between:1,200']]);

        return AttendanceResource::collection(
            $student->attendances()
                ->when($request->filled('updated_since'), fn ($q) => $q->where('updated_at', '>', $request->date('updated_since')))
                ->orderByDesc('date')->paginate($request->integer('per_page', 60))
        );
    }
}
