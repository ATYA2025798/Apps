<?php

use App\Actions\Certificates\BulkIssueCertificates;
use App\Actions\Certificates\IssueCertificate;
use App\Actions\Certificates\RevokeCertificate;
use App\Actions\Enrollments\EnrollStudent;
use App\Actions\Payments\RecordPayment;
use App\Enums\AttendanceMethod;
use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentPlan;
use App\Enums\SessionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Assessment;
use App\Models\Attendance;
use App\Models\Certificate;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\Group;
use App\Models\Student;
use App\Queries\EnrollmentProgress;

/** Close the first $held sessions and give the student $attended presences among them. */
function attend(Group $group, Student $student, int $held, int $attended): void
{
    foreach ($group->sessions()->limit($held)->get() as $i => $session) {
        $session->update(['status' => SessionStatus::Closed]);
        Attendance::create([
            'group_session_id' => $session->id, 'student_id' => $student->id,
            'status' => $i < $attended ? AttendanceStatus::Present : AttendanceStatus::Absent,
            'method' => AttendanceMethod::Manual,
        ]);
    }
}

function grade(Group $group, Student $student, float $score, int $weight = 100): void
{
    $a = Assessment::firstOrCreate(['group_id' => $group->id, 'title' => 'نهائي'], ['weight' => $weight, 'max_score' => 100]);
    Grade::updateOrCreate(['assessment_id' => $a->id, 'student_id' => $student->id], ['score' => $score]);
}

function payAll(Enrollment $e, $by): void
{
    foreach ($e->installments()->whereNull('paid_at')->get() as $i) {
        app(RecordPayment::class)->handle($i, PaymentMethod::Cash, $by);
    }
}

beforeEach(function () {
    $this->a = academy();
    $this->e = $this->a['enrollment'];
});

it('computes attendance %, final grade and payment state for an enrollment', function () {
    attend($this->a['group'], $this->a['student'], 8, 6);
    grade($this->a['group'], $this->a['student'], 72);
    $p = EnrollmentProgress::for($this->e);
    expect($p->heldSessions())->toBe(8)->and($p->attendedSessions())->toBe(6)->and($p->attendancePct())->toBe(75.0)
        ->and($p->gradePct())->toBe(72.0)->and($p->eligibility()->reasons)->toBe(['in_progress', 'payment']);
    $this->a['group']->update(['status' => 'finished']);
    expect(EnrollmentProgress::for($this->e->refresh())->eligibility()->reasons)->toBe(['payment']);
});

it('refuses to issue when attendance, grade or payment fall short', function () {
    attend($this->a['group'], $this->a['student'], 8, 5); // 62.5%
    grade($this->a['group'], $this->a['student'], 50);
    $this->a['group']->update(['status' => 'finished']);
    expect(fn () => app(IssueCertificate::class)->handle($this->e, $this->a['registrar']))
        ->toThrow(BusinessRuleException::class, __('academia.eligibility.attendance'));
    expect(EnrollmentProgress::for($this->e)->eligibility()->reasons)->toBe(['attendance', 'grade', 'payment']);
});

it('issues a certificate with serial ACA-YYYY-NNNNNN and a random verify token', function () {
    attend($this->a['group'], $this->a['student'], 8, 8);
    grade($this->a['group'], $this->a['student'], 90);
    payAll($this->e, $this->a['registrar']);
    $this->a['group']->update(['status' => 'finished']);

    $c = app(IssueCertificate::class)->handle($this->e, $this->a['registrar']);
    expect($c->serial)->toBe('ACA-2026-000001')
        ->and(strlen($c->verify_token))->toBe(40)
        ->and($c->attendance_pct)->toBe(100.0)->and($c->grade_pct)->toBe(90.0)
        ->and($this->e->refresh()->status)->toBe(EnrollmentStatus::Completed);
    expect(app(IssueCertificate::class)->nextSerial(2026))->toBe('ACA-2026-000002');
    // a second certificate for the same enrollment is refused
    expect(fn () => app(IssueCertificate::class)->handle($this->e, $this->a['registrar']))->toThrow(BusinessRuleException::class);
});

it('bulk-issues to eligible students only and explains the others', function () {
    [$weak] = studentWithLogin('طالب ضعيف الحضور');
    $weakEnrollment = app(EnrollStudent::class)->handle($weak, $this->a['group'], PaymentPlan::Full);
    attend($this->a['group'], $this->a['student'], 8, 7);
    foreach ($this->a['group']->sessions()->limit(8)->get() as $i => $s) {
        Attendance::create(['group_session_id' => $s->id, 'student_id' => $weak->id, 'status' => $i < 3 ? 'present' : 'absent', 'method' => 'manual']);
    }
    grade($this->a['group'], $this->a['student'], 80);
    grade($this->a['group'], $weak, 80);
    payAll($this->e, $this->a['registrar']);
    payAll($weakEnrollment, $this->a['registrar']);
    $this->a['group']->update(['status' => 'finished']);

    $r = app(BulkIssueCertificates::class)->handle($this->a['group'], $this->a['registrar']);
    expect($r['issued'])->toHaveCount(1)->and($r['issued'][0]->enrollment_id)->toBe($this->e->id)
        ->and($r['skipped'])->toHaveCount(1)
        ->and($r['skipped'][0]['student'])->toBe('طالب ضعيف الحضور')
        ->and($r['skipped'][0]['reasons'])->toBe([__('academia.eligibility.attendance')]);

    // running it again issues nothing new and does not list already-certified students
    $again = app(BulkIssueCertificates::class)->handle($this->a['group'], $this->a['registrar']);
    expect($again['issued'])->toBe([])->and($again['skipped'])->toHaveCount(1);
    expect(Certificate::count())->toBe(1);
});

it('revokes with a reason, once', function () {
    attend($this->a['group'], $this->a['student'], 4, 4);
    payAll($this->e, $this->a['registrar']);
    $this->a['group']->update(['status' => 'finished']);
    $c = app(IssueCertificate::class)->handle($this->e, $this->a['registrar']);
    expect(fn () => app(RevokeCertificate::class)->handle($c, '  '))->toThrow(BusinessRuleException::class);
    app(RevokeCertificate::class)->handle($c, 'خطأ في الاسم');
    expect($c->refresh()->isRevoked())->toBeTrue()->and($c->revoke_reason)->toBe('خطأ في الاسم');
    expect(fn () => app(RevokeCertificate::class)->handle($c, 'مرة ثانية'))->toThrow(BusinessRuleException::class);
    // after revocation a new certificate may be issued
    expect(app(IssueCertificate::class)->handle($this->e, $this->a['registrar'])->serial)->toBe('ACA-2026-000002');
});

it('treats an older valid certificate as active even when a newer duplicate was revoked', function () {
    $make = fn (string $serial, ?string $revoked) => Certificate::create([
        'enrollment_id' => $this->e->id, 'serial' => $serial, 'verify_token' => str_pad($serial, 40, 'x'),
        'attendance_pct' => 100, 'issued_at' => now(), 'revoked_at' => $revoked,
    ]);
    $valid = $make('ACA-2026-000010', null);
    $make('ACA-2026-000011', now()->toDateTimeString());
    expect($this->e->activeCertificate()->first()?->id)->toBe($valid->id)
        ->and(EnrollmentProgress::for($this->e)->eligibility()->reasons)->toContain('already_issued');
});

it('E2E: refuses a certificate while the course still has sessions to hold (100% of 1 session is not enough)', function () {
    // Found in the E2E cycle: a fully-paid student who attended the first session of a running group was "eligible".
    attend($this->a['group'], $this->a['student'], 1, 1);
    payAll($this->e, $this->a['registrar']);
    expect(EnrollmentProgress::for($this->e)->eligibility()->reasons)->toBe(['in_progress'])
        ->and(fn () => app(IssueCertificate::class)->handle($this->e, $this->a['registrar']))
        ->toThrow(BusinessRuleException::class, __('academia.eligibility.in_progress'));
    expect(app(BulkIssueCertificates::class)->handle($this->a['group'], $this->a['registrar'])['issued'])->toBe([]);

    // Once every remaining session is held (or cancelled), the rule is lifted even before the group is marked finished.
    $this->a['group']->sessions()->where('status', 'scheduled')->get()->each(function ($s) {
        $s->update(['status' => SessionStatus::Closed]);
        Attendance::create(['group_session_id' => $s->id, 'student_id' => $this->a['student']->id, 'status' => 'present', 'method' => 'manual']);
    });
    expect(EnrollmentProgress::for($this->e->refresh())->eligibility()->eligible())->toBeTrue();
});
