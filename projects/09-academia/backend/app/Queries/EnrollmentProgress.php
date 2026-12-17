<?php

namespace App\Queries;

use App\Domain\Attendance\AttendanceRate;
use App\Domain\Certificates\Eligibility;
use App\Domain\Grades\FinalGrade;
use App\Enums\EnrollmentStatus;
use App\Enums\GroupStatus;
use App\Enums\SessionStatus;
use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\Grade;

/** Attendance %, final grade %, payment status and certificate eligibility for one enrollment. */
class EnrollmentProgress
{
    public function __construct(public readonly Enrollment $enrollment) {}

    public static function for(Enrollment $enrollment): self
    {
        return new self($enrollment);
    }

    public function heldSessions(): int
    {
        return $this->enrollment->group->sessions()->where('status', SessionStatus::Closed->value)->count();
    }

    public function attendedSessions(): int
    {
        return Attendance::query()
            ->where('student_id', $this->enrollment->student_id)
            ->whereIn('status', ['present', 'late'])
            ->whereHas('session', fn ($q) => $q->where('group_id', $this->enrollment->group_id)->where('status', SessionStatus::Closed->value))
            ->count();
    }

    public function attendancePct(): float
    {
        return AttendanceRate::percent($this->attendedSessions(), $this->heldSessions());
    }

    public function gradePct(): ?float
    {
        $assessments = $this->enrollment->group->assessments()->get();
        if ($assessments->isEmpty()) {
            return null;
        }
        $scores = Grade::query()->where('student_id', $this->enrollment->student_id)
            ->whereIn('assessment_id', $assessments->pluck('id'))->pluck('score', 'assessment_id');

        return FinalGrade::percent($assessments->map(fn ($a) => [
            'weight' => $a->weight,
            'max' => $a->max_score,
            'score' => $scores[$a->id] ?? null,
        ])->values()->all());
    }

    public function eligibility(): Eligibility
    {
        $course = $this->enrollment->group->course;

        return Eligibility::evaluate(
            $this->attendancePct(),
            (int) $course->min_attendance_pct,
            $this->gradePct(),
            (int) $course->min_grade_pct,
            $this->enrollment->isFullyPaid(),
            $this->enrollment->activeCertificate()->exists(),
            $this->enrollment->status === EnrollmentStatus::Dropped,
            $this->courseInProgress(),
        );
    }

    /** Sessions still to be held (scheduled/open) while the group is not marked finished. */
    public function courseInProgress(): bool
    {
        $group = $this->enrollment->group;
        if ($group->status === GroupStatus::Finished) {
            return false;
        }

        return $group->sessions()->whereIn('status', [SessionStatus::Scheduled->value, SessionStatus::Open->value])->exists();
    }
}
