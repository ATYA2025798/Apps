<?php

namespace App\Http\Controllers\Api\Student;

use App\Actions\Attendance\ScanAttendance;
use App\Enums\EnrollmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\AttendanceResource;
use App\Http\Resources\CertificateResource;
use App\Http\Resources\EnrollmentResource;
use App\Http\Resources\InstallmentResource;
use App\Http\Resources\SessionResource;
use App\Models\Attendance;
use App\Models\Certificate;
use App\Models\GroupSession;
use App\Models\Installment;
use App\Models\Student;
use App\Services\Pdf\CertificatePdf;
use App\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

/** Student app endpoints. Everything is scoped to the signed-in student's own records. */
class StudentController extends Controller
{
    private function student(Request $request): Student
    {
        $student = $request->user()->student;
        abort_unless($student !== null, 403, __('This action is unauthorized.'));

        return $student;
    }

    /** GET /me/enrollments — my courses with attendance %, grade and certificate progress. */
    public function enrollments(Request $request): AnonymousResourceCollection
    {
        $request->validate(['updated_since' => ['nullable', 'date']]);
        $items = $this->student($request)->enrollments()
            ->with(['group.course', 'group.trainer', 'group.room'])
            ->when($request->filled('updated_since'), fn ($q) => $q->where('updated_at', '>', $request->date('updated_since')))
            ->latest('enrolled_at')
            ->paginate(50);

        return EnrollmentResource::collection($items);
    }

    /** GET /me/schedule?from=&days=14 — upcoming sessions (today first) with my attendance. Cancelled ones stay in the list, marked cancelled, so nobody comes for nothing. */
    public function schedule(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate(['from' => ['nullable', 'date_format:Y-m-d'], 'days' => ['nullable', 'integer', 'min:1', 'max:60']]);
        $student = $this->student($request);
        $from = $data['from'] ?? Clock::today();
        $until = CarbonImmutable::parse($from)->addDays((int) ($data['days'] ?? 14))->toDateString();
        $groupIds = $student->enrollments()->attending()->pluck('group_id');

        $sessions = GroupSession::query()->whereIn('group_id', $groupIds)
            ->whereDate('date', '>=', $from)->whereDate('date', '<=', $until)
            ->with(['group.course', 'group.room', 'group.trainer'])
            ->orderBy('date')->orderBy('start_time')->get();
        $mine = Attendance::query()->where('student_id', $student->id)->whereIn('group_session_id', $sessions->pluck('id'))->get()->keyBy('group_session_id');
        $sessions->each(fn ($s) => $s->my_attendance = $mine[$s->id] ?? null);

        return SessionResource::collection($sessions);
    }

    /** POST /attendance/scan {payload} — the rotating QR from the hall screen. */
    public function scan(Request $request, ScanAttendance $scan): JsonResponse
    {
        $data = $request->validate(['payload' => ['required', 'string', 'max:255']]);
        $result = $scan->handle($this->student($request), $data['payload']);
        $attendance = $result['attendance']->load('session.group.course');
        $message = $result['already_recorded']
            ? __('academia.qr.already')
            : ($attendance->status->value === 'late' ? __('academia.qr.recorded_late') : __('academia.qr.recorded'));

        return response()->json([
            'message' => $message,
            'already_recorded' => $result['already_recorded'],
            'attendance' => new AttendanceResource($attendance),
            'session' => new SessionResource($attendance->session),
        ], $result['already_recorded'] ? 200 : 201);
    }

    /** GET /me/installments */
    public function installments(Request $request): AnonymousResourceCollection
    {
        $request->validate(['updated_since' => ['nullable', 'date']]);
        $items = Installment::query()
            ->whereHas('enrollment', fn ($q) => $q->where('student_id', $this->student($request)->id))
            // What a student who withdrew had not paid is no longer asked for (same rule as the reminder list).
            ->where(fn ($q) => $q->whereNotNull('paid_at')->orWhereHas('enrollment', fn ($e) => $e->where('status', '!=', EnrollmentStatus::Dropped->value)))
            ->with('enrollment.group.course')
            ->when($request->filled('updated_since'), fn ($q) => $q->where('updated_at', '>', $request->date('updated_since')))
            ->orderBy('due_date')
            ->paginate(100);

        return InstallmentResource::collection($items);
    }

    /** GET /me/certificates */
    public function certificates(Request $request): AnonymousResourceCollection
    {
        $items = Certificate::query()
            ->whereHas('enrollment', fn ($q) => $q->where('student_id', $this->student($request)->id))
            ->with('enrollment.group.course')
            ->latest('issued_at')
            ->paginate(50);

        return CertificateResource::collection($items);
    }

    /** GET /me/certificates/{certificate}/pdf */
    public function certificatePdf(Request $request, Certificate $certificate, CertificatePdf $pdf): Response
    {
        $this->authorize('view', $certificate);

        return response($pdf->render($certificate), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$pdf->filename($certificate).'"',
        ]);
    }
}
