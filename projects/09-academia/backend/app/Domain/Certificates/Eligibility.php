<?php

namespace App\Domain\Certificates;

/** Result of checking certificate eligibility for one enrollment (spec §3). */
final class Eligibility
{
    /** @param list<string> $reasons translation keys under academia.eligibility.* */
    public function __construct(
        public readonly float $attendancePct,
        public readonly ?float $gradePct,
        public readonly bool $fullyPaid,
        public readonly array $reasons,
    ) {}

    public static function evaluate(
        float $attendancePct,
        int $minAttendance,
        ?float $gradePct,
        int $minGrade,
        bool $fullyPaid,
        bool $hasActiveCertificate = false,
        bool $dropped = false,
        bool $courseInProgress = false,
    ): self {
        $reasons = [];
        if ($dropped) {
            $reasons[] = 'dropped';
        }
        if ($courseInProgress) {
            // A certificate attests the whole course: 100% of the first session out of ten is not "attendance ≥ min".
            $reasons[] = 'in_progress';
        }
        if ($hasActiveCertificate) {
            $reasons[] = 'already_issued';
        }
        if ($attendancePct < $minAttendance) {
            $reasons[] = 'attendance';
        }
        if ($gradePct !== null && $gradePct < $minGrade) {
            $reasons[] = 'grade';
        }
        if (! $fullyPaid) {
            $reasons[] = 'payment';
        }

        return new self($attendancePct, $gradePct, $fullyPaid, $reasons);
    }

    public function eligible(): bool
    {
        return $this->reasons === [];
    }

    /** @return list<string> */
    public function reasonLabels(): array
    {
        return array_map(fn ($r) => __('academia.eligibility.'.$r), $this->reasons);
    }
}
