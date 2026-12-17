<?php

namespace App\Http\Resources;

use App\Models\Enrollment;
use App\Queries\EnrollmentProgress;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Enrollment — student view: progress towards the certificate. */
class EnrollmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $progress = EnrollmentProgress::for($this->resource);
        $eligibility = $progress->eligibility();
        $course = $this->group->course;

        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'payment_plan' => $this->payment_plan->value,
            'group' => new GroupResource($this->group),
            'course' => ['id' => $course->id, 'title' => $course->title, 'duration_hours' => $course->duration_hours],
            'price_minor' => $this->price_minor,
            'paid_minor' => $this->paidMinor(),
            'balance_minor' => $this->balanceMinor(),
            'currency' => $this->currency->value,
            'held_sessions' => $progress->heldSessions(),
            'attended_sessions' => $progress->attendedSessions(),
            'attendance_pct' => $eligibility->attendancePct,
            'grade_pct' => $eligibility->gradePct,
            'min_attendance_pct' => $course->min_attendance_pct,
            'min_grade_pct' => $course->min_grade_pct,
            'certificate_eligible' => $eligibility->eligible(),
            'certificate_blockers' => array_values(array_diff($eligibility->reasons, ['already_issued'])),
            'has_certificate' => in_array('already_issued', $eligibility->reasons, true),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
