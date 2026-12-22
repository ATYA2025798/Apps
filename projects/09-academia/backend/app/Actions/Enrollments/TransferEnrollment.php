<?php

namespace App\Actions\Enrollments;

use App\Enums\EnrollmentStatus;
use App\Enums\GroupStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Enrollment;
use App\Models\Group;
use Illuminate\Support\Facades\DB;

/** Move a student to another group of the same course: the price, the installments and what was paid move with the enrollment. */
class TransferEnrollment
{
    public function handle(Enrollment $enrollment, Group $to): Enrollment
    {
        return DB::transaction(function () use ($enrollment, $to) {
            $to = Group::query()->lockForUpdate()->findOrFail($to->id);
            $enrollment->refresh();
            if (! in_array($enrollment->status, [EnrollmentStatus::Active, EnrollmentStatus::Pending], true)) {
                throw new BusinessRuleException(__('academia.enroll.not_active'), 'status');
            }
            if ($to->course_id !== $enrollment->group->course_id) {
                throw new BusinessRuleException(__('academia.enroll.other_course'), 'group_id');
            }
            if ($to->status === GroupStatus::Finished) {
                throw new BusinessRuleException(__('academia.enroll.group_finished'), 'group_id');
            }
            if (Enrollment::withTrashed()->where('student_id', $enrollment->student_id)->where('group_id', $to->id)->exists()) {
                throw new BusinessRuleException(__('academia.enroll.duplicate'), 'group_id');
            }
            if ($to->seatsTaken() >= $to->capacity) {
                throw new BusinessRuleException(__('academia.enroll.full'), 'group_id');
            }
            $enrollment->update(['group_id' => $to->id]);

            return $enrollment->refresh();
        });
    }
}
