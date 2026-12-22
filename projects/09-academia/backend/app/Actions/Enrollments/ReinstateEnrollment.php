<?php

namespace App\Actions\Enrollments;

use App\Enums\EnrollmentStatus;
use App\Enums\GroupStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Enrollment;
use App\Models\Group;
use Illuminate\Support\Facades\DB;

/** Undo a withdrawal (pressed by mistake, or the student came back): same price, same installments, same attendance. */
class ReinstateEnrollment
{
    public function handle(Enrollment $enrollment): Enrollment
    {
        return DB::transaction(function () use ($enrollment) {
            $group = Group::query()->lockForUpdate()->findOrFail($enrollment->group_id);
            $enrollment->refresh();
            if ($enrollment->status !== EnrollmentStatus::Dropped) {
                throw new BusinessRuleException(__('academia.enroll.not_dropped'), 'status');
            }
            if ($group->status === GroupStatus::Finished) {
                throw new BusinessRuleException(__('academia.enroll.group_finished'), 'group_id');
            }
            if ($group->seatsTaken() >= $group->capacity) {
                throw new BusinessRuleException(__('academia.enroll.full'), 'group_id');
            }
            $enrollment->update(['status' => EnrollmentStatus::Active, 'dropped_at' => null]);

            return $enrollment;
        });
    }
}
