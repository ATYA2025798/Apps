<?php

namespace App\Actions\Registration;

use App\Actions\Enrollments\EnrollStudent;
use App\Enums\PaymentPlan;
use App\Enums\RequestStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Enrollment;
use App\Models\Group;
use App\Models\RegistrationRequest;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Registrar turns a pre-registration into a student (matched by phone) + enrollment.
 * A parent often registers two children with one phone: when the phone already belongs to a student with another name,
 * the registrar has to say it is the same person, or give the new student a phone of their own.
 */
class ConvertRegistrationRequest
{
    public function __construct(private EnrollStudent $enroll) {}

    public function handle(RegistrationRequest $request, Group $group, PaymentPlan $plan, int $discountMinor = 0, int $installments = 1, ?string $phone = null, bool $samePerson = false): Enrollment
    {
        return DB::transaction(function () use ($request, $group, $plan, $discountMinor, $installments, $phone, $samePerson) {
            $phone ??= $request->phone;
            $student = Student::withTrashed()->firstOrCreate(['phone' => $phone], ['name' => $request->name, 'city' => $request->city]);
            if (! $samePerson && ! self::sameName($student->name, $request->name)) {
                throw new BusinessRuleException(__('academia.registration.phone_of_other', ['name' => $student->name]), 'phone');
            }
            if ($student->trashed()) {
                $student->restore();
            }
            $enrollment = $this->enroll->handle($student, $group, $plan, $discountMinor, $installments);
            $request->update(['status' => RequestStatus::Enrolled, 'student_id' => $student->id, 'group_id' => $group->id]);

            return $enrollment;
        });
    }

    public static function sameName(string $a, string $b): bool
    {
        return Str::squish($a) === Str::squish($b);
    }
}
