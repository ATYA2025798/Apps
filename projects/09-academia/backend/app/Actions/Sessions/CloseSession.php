<?php

namespace App\Actions\Sessions;

use App\Enums\AttendanceMethod;
use App\Enums\AttendanceStatus;
use App\Enums\SessionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Attendance;
use App\Models\GroupSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Closing a session marks every attending student without a record as absent (method: system). */
class CloseSession
{
    /** @return int absences recorded */
    public function handle(GroupSession $session, User $by): int
    {
        if ($session->status !== SessionStatus::Open) {
            throw new BusinessRuleException(__('academia.session.not_open'), 'session');
        }

        return DB::transaction(function () use ($session, $by) {
            $recorded = $session->attendances()->pluck('student_id')->all();
            $missing = $session->group->attendingEnrollments()->whereNotIn('student_id', $recorded)->pluck('student_id');
            foreach ($missing as $studentId) {
                Attendance::create([
                    'group_session_id' => $session->id, 'student_id' => $studentId,
                    'status' => AttendanceStatus::Absent, 'method' => AttendanceMethod::System, 'recorded_by' => $by->id,
                ]);
            }
            $session->update(['status' => SessionStatus::Closed, 'closed_at' => now()]);

            return $missing->count();
        });
    }
}
