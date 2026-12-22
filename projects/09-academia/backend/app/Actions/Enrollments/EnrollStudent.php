<?php

namespace App\Actions\Enrollments;

use App\Domain\Payments\InstallmentSplitter;
use App\Enums\EnrollmentStatus;
use App\Enums\GroupStatus;
use App\Enums\PaymentPlan;
use App\Exceptions\BusinessRuleException;
use App\Models\Enrollment;
use App\Models\Group;
use App\Models\Installment;
use App\Models\Student;
use App\Support\Clock;
use Illuminate\Support\Facades\DB;

/**
 * Enroll a student in a group: price after discount, payment plan (full = one installment due today,
 * installments = N monthly parts starting at the later of today and the group start).
 */
class EnrollStudent
{
    public function handle(
        Student $student,
        Group $group,
        PaymentPlan $plan,
        int $discountMinor = 0,
        int $installmentCount = 1,
        ?string $notes = null,
    ): Enrollment {
        return DB::transaction(function () use ($student, $group, $plan, $discountMinor, $installmentCount, $notes) {
            // The group row is locked so two registrars cannot both take the last seat, and a double click enrolls once.
            $group = Group::query()->lockForUpdate()->findOrFail($group->id);
            if ($group->status === GroupStatus::Finished) {
                throw new BusinessRuleException(__('academia.enroll.group_finished'), 'group_id');
            }
            $before = Enrollment::withTrashed()->where('student_id', $student->id)->where('group_id', $group->id)->first();
            if ($before) {
                throw new BusinessRuleException(__($before->status === EnrollmentStatus::Dropped ? 'academia.enroll.dropped_before' : 'academia.enroll.duplicate'), 'group_id');
            }
            if ($group->seatsTaken() >= $group->capacity) {
                throw new BusinessRuleException(__('academia.enroll.full'), 'group_id');
            }

            $course = $group->course;
            $list = (int) $course->price_minor;
            if ($discountMinor < 0 || $discountMinor > $list) {
                throw new BusinessRuleException(__('academia.enroll.bad_discount'), 'discount');
            }
            $count = $plan === PaymentPlan::Full ? 1 : $installmentCount;
            if ($plan === PaymentPlan::Installments && ($count < 2 || $count > 12)) {
                throw new BusinessRuleException(__('academia.enroll.bad_installments'), 'installments');
            }

            $enrollment = Enrollment::create([
                'student_id' => $student->id,
                'group_id' => $group->id,
                'list_price_minor' => $list,
                'discount_minor' => $discountMinor,
                'price_minor' => $list - $discountMinor,
                'currency' => $course->currency,
                'payment_plan' => $plan,
                'status' => EnrollmentStatus::Active,
                'enrolled_at' => now(),
                'notes' => $notes,
            ]);
            $today = Clock::today();
            $first = $plan === PaymentPlan::Full ? $today : max($today, $group->start_date->toDateString());
            // A full scholarship owes nothing: a zero installment would ask for a payment and hold back the certificate.
            foreach (InstallmentSplitter::split($enrollment->price_minor, $count, $first) as $row) {
                if ($row['amount_minor'] === 0) {
                    continue;
                }
                Installment::create($row + ['enrollment_id' => $enrollment->id, 'currency' => $course->currency]);
            }

            return $enrollment;
        });
    }
}
