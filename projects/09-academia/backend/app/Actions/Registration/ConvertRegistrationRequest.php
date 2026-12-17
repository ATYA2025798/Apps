<?php

namespace App\Actions\Registration;

use App\Actions\Enrollments\EnrollStudent;
use App\Enums\PaymentPlan;
use App\Enums\RequestStatus;
use App\Models\Enrollment;
use App\Models\Group;
use App\Models\RegistrationRequest;
use App\Models\Student;
use Illuminate\Support\Facades\DB;

/** Registrar turns a pre-registration into a student (matched by phone) + enrollment. */
class ConvertRegistrationRequest
{
    public function __construct(private EnrollStudent $enroll) {}

    public function handle(RegistrationRequest $request, Group $group, PaymentPlan $plan, int $discountMinor = 0, int $installments = 1): Enrollment
    {
        return DB::transaction(function () use ($request, $group, $plan, $discountMinor, $installments) {
            $student = Student::query()->firstOrCreate(['phone' => $request->phone], ['name' => $request->name, 'city' => $request->city]);
            $enrollment = $this->enroll->handle($student, $group, $plan, $discountMinor, $installments);
            $request->update(['status' => RequestStatus::Enrolled, 'student_id' => $student->id, 'group_id' => $group->id]);

            return $enrollment;
        });
    }
}
