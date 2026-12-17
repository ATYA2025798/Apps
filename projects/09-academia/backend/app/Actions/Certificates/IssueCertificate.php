<?php

namespace App\Actions\Certificates;

use App\Enums\EnrollmentStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Certificate;
use App\Models\Enrollment;
use App\Models\User;
use App\Queries\EnrollmentProgress;
use App\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Issue one certificate after checking eligibility (attendance ≥ min, grade ≥ min, fully paid). */
class IssueCertificate
{
    public function handle(Enrollment $enrollment, User $by, ?CarbonImmutable $at = null): Certificate
    {
        $at ??= CarbonImmutable::now();

        return DB::transaction(function () use ($enrollment, $by, $at) {
            // Lock the enrollment and evaluate inside the transaction so concurrent single/bulk issuing
            // cannot create two active certificates for the same enrollment.
            $enrollment = Enrollment::query()->lockForUpdate()->findOrFail($enrollment->id);
            $eligibility = EnrollmentProgress::for($enrollment)->eligibility();
            if (! $eligibility->eligible()) {
                throw new BusinessRuleException(implode('، ', $eligibility->reasonLabels()), 'eligibility');
            }

            $certificate = Certificate::create([
                'enrollment_id' => $enrollment->id,
                'serial' => $this->nextSerial($at->setTimezone(Clock::TZ)->year),
                'verify_token' => Str::random(40),
                'attendance_pct' => $eligibility->attendancePct,
                'grade_pct' => $eligibility->gradePct,
                'issued_at' => $at,
                'issued_by' => $by->id,
            ]);
            $enrollment->update(['status' => EnrollmentStatus::Completed]);

            return $certificate;
        }, 3); // MAX(serial) FOR UPDATE can deadlock on MySQL for the first serial of a year: retry the transaction.
    }

    /** ACA-2026-000123 — sequential per year. */
    public function nextSerial(int $year): string
    {
        $prefix = config('academia.serial_prefix').'-'.$year.'-';
        $last = Certificate::query()->where('serial', 'like', $prefix.'%')->lockForUpdate()->max('serial');
        $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $next, 6, '0', STR_PAD_LEFT);
    }
}
