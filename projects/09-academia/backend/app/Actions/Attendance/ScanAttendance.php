<?php

namespace App\Actions\Attendance;

use App\Domain\Attendance\QrToken;
use App\Enums\AttendanceMethod;
use App\Enums\AttendanceStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Attendance;
use App\Models\GroupSession;
use App\Models\Student;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Student scans the hall QR (spec §3): verify HMAC + expiry → session must be open →
 * student must be enrolled (active/completed) in the session's group → one record per session.
 */
class ScanAttendance
{
    public function __construct(private QrToken $tokens) {}

    /** @return array{attendance: Attendance, already_recorded: bool} */
    public function handle(Student $student, string $payload, ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $sessionId = $this->tokens->verify($payload, $now);

        $session = GroupSession::query()->find($sessionId);
        if (! $session || ! $session->isOpen()) {
            throw new BusinessRuleException(__('academia.qr.session_closed'), 'payload');
        }
        $enrolled = $session->group->attendingEnrollments()->where('student_id', $student->id)->exists();
        if (! $enrolled) {
            throw new BusinessRuleException(__('academia.qr.not_enrolled'), 'payload');
        }

        $existing = Attendance::query()->where('group_session_id', $session->id)->where('student_id', $student->id)->first();
        if ($existing) {
            return ['attendance' => $existing, 'already_recorded' => true];
        }

        $late = $now->greaterThan($session->startsAt()->addMinutes((int) config('academia.late_after_minutes')));
        try {
            $attendance = Attendance::create([
                'group_session_id' => $session->id,
                'student_id' => $student->id,
                'status' => $late ? AttendanceStatus::Late : AttendanceStatus::Present,
                'method' => AttendanceMethod::Qr,
                'scanned_at' => $now,
            ]);
        } catch (UniqueConstraintViolationException) {
            // Two scans raced; the unique index keeps a single record.
            $attendance = Attendance::query()->where('group_session_id', $session->id)->where('student_id', $student->id)->firstOrFail();

            return ['attendance' => $attendance, 'already_recorded' => true];
        }

        return ['attendance' => $attendance, 'already_recorded' => false];
    }
}
