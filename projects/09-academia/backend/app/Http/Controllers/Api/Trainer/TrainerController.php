<?php

namespace App\Http\Controllers\Api\Trainer;

use App\Actions\Attendance\MarkAttendance;
use App\Actions\Sessions\CloseSession;
use App\Actions\Sessions\OpenSession;
use App\Domain\Attendance\QrToken;
use App\Enums\AttendanceStatus;
use App\Enums\SessionStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\AttendanceResource;
use App\Http\Resources\GroupResource;
use App\Http\Resources\SessionResource;
use App\Models\Group;
use App\Models\GroupSession;
use App\Queries\EnrollmentProgress;
use App\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/** Trainer app endpoints: own groups only (GroupPolicy / GroupSessionPolicy). */
class TrainerController extends Controller
{
    /** GET /trainer/groups — my running/open groups first, with the next session. */
    public function groups(Request $request): AnonymousResourceCollection
    {
        $groups = Group::query()->taughtBy($request->user())
            ->with(['course', 'room', 'trainer'])
            ->withCount(['attendingEnrollments', 'sessions', 'sessions as held_sessions_count' => fn ($q) => $q->where('status', SessionStatus::Closed->value)])
            ->orderByRaw("case status when 'running' then 0 when 'open' then 1 else 2 end")
            ->orderBy('start_date')
            ->get();
        $today = Clock::today();
        foreach ($groups as $group) {
            $group->next_session = $group->sessions()->whereIn('status', ['scheduled', 'open'])->whereDate('date', '>=', $today)->first();
        }

        return GroupResource::collection($groups);
    }

    /** GET /trainer/groups/{group}/sessions */
    public function sessions(Request $request, Group $group): AnonymousResourceCollection
    {
        $this->authorize('view', $group);

        return SessionResource::collection(
            $group->sessions()->with('group.course', 'group.room', 'group.trainer')
                ->withCount(['attendances as present_attendances_count' => fn ($q) => $q->whereIn('status', ['present', 'late'])])
                ->get()
        );
    }

    /** GET /trainer/groups/{group}/students — roster with attendance % and grade. */
    public function students(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);
        $rows = $group->attendingEnrollments()->with('student', 'group.course')->get()->map(function ($e) {
            $p = EnrollmentProgress::for($e);

            return [
                'student_id' => $e->student_id,
                'name' => $e->student->name,
                'phone' => $e->student->phone,
                'attendance_pct' => $p->attendancePct(),
                'grade_pct' => $p->gradePct(),
            ];
        })->sortBy('name')->values();

        return response()->json(['data' => $rows]);
    }

    /** POST /sessions/{session}/open */
    public function open(Request $request, GroupSession $session, OpenSession $open): SessionResource
    {
        $this->authorize('run', $session);

        return new SessionResource($open->handle($session, $request->user())->load('group.course', 'group.room', 'group.trainer'));
    }

    /** POST /sessions/{session}/close */
    public function close(Request $request, GroupSession $session, CloseSession $close): JsonResponse
    {
        $this->authorize('run', $session);
        $absent = $close->handle($session, $request->user());

        return response()->json([
            'message' => __('academia.session.closed', ['count' => $absent]),
            'session' => new SessionResource($session->refresh()->load('group.course', 'group.room', 'group.trainer')),
        ]);
    }

    /** GET /sessions/{session}/qr — a fresh signed payload (call every `rotate_seconds`). */
    public function qr(Request $request, GroupSession $session, QrToken $tokens): JsonResponse
    {
        $this->authorize('run', $session);
        abort_unless($session->isOpen(), 422, __('academia.session.not_open'));
        $qr = $tokens->issue($session->id, CarbonImmutable::now());

        return response()->json([
            'payload' => $qr->payload,
            'expires_at' => $qr->expiresAt->toIso8601String(),
            'rotate_seconds' => (int) config('academia.qr_rotate_seconds'),
            'ttl_seconds' => $tokens->ttl(),
            'present_count' => $session->presentCount(),
            'enrolled_count' => $session->group->attendingEnrollments()->count(),
        ])->header('Cache-Control', 'no-store');
    }

    /** GET /sessions/{session}/attendance — roster with each student's status for this session. */
    public function attendance(Request $request, GroupSession $session): JsonResponse
    {
        $this->authorize('view', $session);
        $records = $session->attendances()->get()->keyBy('student_id');
        $rows = $session->group->attendingEnrollments()->with('student')->get()->map(function ($e) use ($records) {
            $r = $records->get($e->student_id);

            return [
                'student_id' => $e->student_id,
                'name' => $e->student->name,
                'status' => $r?->status->value,
                'status_label' => $r?->status->label(),
                'method' => $r?->method->value,
                'method_label' => $r?->method->label(),
                'scanned_at' => $r?->scanned_at?->toIso8601String(),
            ];
        })->sortBy('name')->values();

        return response()->json([
            'session' => new SessionResource($session->load('group.course', 'group.room', 'group.trainer')),
            'data' => $rows,
        ]);
    }

    /** POST /sessions/{session}/attendance/manual {student_id, status} */
    public function manual(Request $request, GroupSession $session, MarkAttendance $mark): AttendanceResource
    {
        $this->authorize('run', $session);
        $data = $request->validate([
            'student_id' => ['required', 'integer'],
            'status' => ['required', Rule::enum(AttendanceStatus::class)],
        ]);

        return new AttendanceResource($mark->handle($session, (int) $data['student_id'], AttendanceStatus::from($data['status']), $request->user())->load('student'));
    }
}
