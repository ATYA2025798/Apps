<?php

namespace App\Actions\Attendance;

use App\Enums\AttendanceMethod;
use App\Enums\AttendanceStatus;
use App\Enums\SessionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Attendance;
use App\Models\GroupSession;
use App\Models\User;

/** Manual attendance by the trainer (or office): create or correct one student's record for an open/closed session. */
class MarkAttendance
{
    public function handle(GroupSession $session, int $studentId, AttendanceStatus $status, User $by): Attendance
    {
        if (! in_array($session->status, [SessionStatus::Open, SessionStatus::Closed], true)) {
            throw new BusinessRuleException(__('academia.session.not_started'), 'session');
        }
        if (! $session->group->attendingEnrollments()->where('student_id', $studentId)->exists()) {
            throw new BusinessRuleException(__('academia.qr.not_enrolled'), 'student_id');
        }

        return Attendance::query()->updateOrCreate(
            ['group_session_id' => $session->id, 'student_id' => $studentId],
            ['status' => $status, 'method' => AttendanceMethod::Manual, 'recorded_by' => $by->id],
        );
    }
}
