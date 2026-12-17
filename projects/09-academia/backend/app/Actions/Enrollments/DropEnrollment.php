<?php

namespace App\Actions\Enrollments;

use App\Enums\EnrollmentStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Enrollment;

/** Student withdraws: status dropped; unpaid installments stay for the record but leave the reminder list. */
class DropEnrollment
{
    public function handle(Enrollment $enrollment): Enrollment
    {
        if ($enrollment->status === EnrollmentStatus::Completed) {
            throw new BusinessRuleException(__('academia.enroll.already_completed'), 'status');
        }
        $enrollment->update(['status' => EnrollmentStatus::Dropped, 'dropped_at' => now()]);

        return $enrollment;
    }
}
