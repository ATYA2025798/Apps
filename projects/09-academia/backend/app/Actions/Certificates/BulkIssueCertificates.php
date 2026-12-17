<?php

namespace App\Actions\Certificates;

use App\Enums\EnrollmentStatus;
use App\Models\Certificate;
use App\Models\Group;
use App\Models\User;
use App\Queries\EnrollmentProgress;

/** "إصدار جماعي": issue for every eligible enrollment of a group; report why the others were skipped. */
class BulkIssueCertificates
{
    public function __construct(private IssueCertificate $issue) {}

    /** @return array{issued: list<Certificate>, skipped: list<array{enrollment_id:int, student:string, reasons:list<string>}>} */
    public function handle(Group $group, User $by): array
    {
        $issued = [];
        $skipped = [];
        $enrollments = $group->enrollments()->with('student')->where('status', '!=', EnrollmentStatus::Dropped->value)->get();
        foreach ($enrollments as $enrollment) {
            $eligibility = EnrollmentProgress::for($enrollment)->eligibility();
            if ($eligibility->eligible()) {
                $issued[] = $this->issue->handle($enrollment, $by);
            } elseif ($eligibility->reasons !== ['already_issued']) {
                $skipped[] = [
                    'enrollment_id' => $enrollment->id,
                    'student' => $enrollment->student->name,
                    'reasons' => $eligibility->reasonLabels(),
                ];
            }
        }

        return ['issued' => $issued, 'skipped' => $skipped];
    }
}
