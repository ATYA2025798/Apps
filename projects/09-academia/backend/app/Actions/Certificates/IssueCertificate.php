<?php

namespace App\Actions\Certificates;

use App\Enums\EnrollmentStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Certificate;
use App\Models\Enrollment;
use App\Models\User;
use App\Queries\EnrollmentProgress;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Issue one certificate after checking eligibility (attendance ≥ min, grade ≥ min, fully paid). */
class IssueCertificate
{
    public function handle(Enrollment $enrollment, User $by, ?CarbonImmutable $at = null): Certificate
    {
        $progress = EnrollmentProgress::for($enrollment);
        $eligibility = $progress->eligibility();
        if (! $eligibility->eligible()) {
            throw new BusinessRuleException(implode('، ', $eligibility->reasonLabels()), 'eligibility');
        }
        $at ??= CarbonImmutable::now();

        return DB::transaction(function () use ($enrollment, $by, $at, $eligibility) {
            $certificate = Certificate::create([
                'enrollment_id' => $enrollment->id,
                'serial' => $this->nextSerial($at->year),
                'verify_token' => Str::random(40),
                'attendance_pct' => $eligibility->attendancePct,
                'grade_pct' => $eligibility->gradePct,
                'issued_at' => $at,
                'issued_by' => $by->id,
            ]);
            $enrollment->update(['status' => EnrollmentStatus::Completed]);

            return $certificate;
        });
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
