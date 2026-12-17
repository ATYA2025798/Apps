<?php

use App\Actions\Attendance\MarkAttendance;
use App\Actions\Attendance\ScanAttendance;
use App\Actions\Enrollments\DropEnrollment;
use App\Actions\Enrollments\EnrollStudent;
use App\Actions\Sessions\CloseSession;
use App\Actions\Sessions\OpenSession;
use App\Domain\Attendance\InvalidQrException;
use App\Domain\Attendance\QrToken;
use App\Enums\AttendanceMethod;
use App\Enums\AttendanceStatus;
use App\Enums\PaymentPlan;
use App\Enums\SessionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Attendance;
use App\Models\Student;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->a = academy();
    $this->session = app(OpenSession::class)->handle($this->a['today'], $this->a['trainerUser']);
    $this->scan = app(ScanAttendance::class);
    $this->payload = fn () => app(QrToken::class)->issue($this->session->id, CarbonImmutable::now())->payload;
});

it('opens only today\'s scheduled session and is idempotent', function () {
    expect($this->session->status)->toBe(SessionStatus::Open)->and($this->session->opened_at)->not->toBeNull();
    expect(app(OpenSession::class)->handle($this->session, $this->a['trainerUser'])->id)->toBe($this->session->id);

    $next = $this->a['group']->sessions()->where('date', '>', '2026-12-19')->first();
    expect(fn () => app(OpenSession::class)->handle($next, $this->a['trainerUser']))->toThrow(BusinessRuleException::class);
});

it('records present for an enrolled student scanning a fresh QR', function () {
    $r = $this->scan->handle($this->a['student'], ($this->payload)());
    expect($r['already_recorded'])->toBeFalse()
        ->and($r['attendance']->status)->toBe(AttendanceStatus::Present)
        ->and($r['attendance']->method)->toBe(AttendanceMethod::Qr)
        ->and($r['attendance']->scanned_at)->not->toBeNull();
});

it('marks a scan more than 15 minutes after the start as late', function () {
    at('2026-12-19 16:20');
    expect($this->scan->handle($this->a['student'], ($this->payload)())['attendance']->status)->toBe(AttendanceStatus::Late);
});

it('rejects an expired QR (screen photo shared later)', function () {
    $payload = ($this->payload)();
    at('2026-12-19 15:56'); // +60 s > 45 s TTL
    expect(fn () => $this->scan->handle($this->a['student'], $payload))->toThrow(InvalidQrException::class);
    expect(Attendance::count())->toBe(0);
});

it('rejects a tampered QR', function () {
    $payload = ($this->payload)();
    $other = $this->a['group']->sessions()->where('id', '!=', $this->session->id)->first();
    $forged = preg_replace('/^ACA1\.\d+\./', 'ACA1.'.$other->id.'.', $payload);
    expect(fn () => $this->scan->handle($this->a['student'], $forged))->toThrow(InvalidQrException::class);
});

it('never records attendance twice for the same session', function () {
    $this->scan->handle($this->a['student'], ($this->payload)());
    $second = $this->scan->handle($this->a['student'], ($this->payload)());
    expect($second['already_recorded'])->toBeTrue()
        ->and(Attendance::where('group_session_id', $this->session->id)->where('student_id', $this->a['student']->id)->count())->toBe(1);
});

it('rejects students not enrolled in the group, or who dropped', function () {
    $stranger = Student::factory()->create();
    expect(fn () => $this->scan->handle($stranger, ($this->payload)()))->toThrow(BusinessRuleException::class, __('academia.qr.not_enrolled'));

    app(DropEnrollment::class)->handle($this->a['enrollment']);
    expect(fn () => $this->scan->handle($this->a['student'], ($this->payload)()))->toThrow(BusinessRuleException::class);
});

it('rejects scans for a session that is not open', function () {
    $payload = ($this->payload)();
    app(CloseSession::class)->handle($this->session, $this->a['trainerUser']);
    expect(fn () => $this->scan->handle($this->a['student'], $payload))->toThrow(BusinessRuleException::class, __('academia.qr.session_closed'));
});

it('marks everyone without a record absent when the session closes', function () {
    $other = Student::factory()->create();
    app(EnrollStudent::class)->handle($other, $this->a['group'], PaymentPlan::Full);
    $this->scan->handle($this->a['student'], ($this->payload)());

    expect(app(CloseSession::class)->handle($this->session, $this->a['trainerUser']))->toBe(1);
    $absent = Attendance::where('student_id', $other->id)->first();
    expect($absent->status)->toBe(AttendanceStatus::Absent)->and($absent->method)->toBe(AttendanceMethod::System)
        ->and($this->session->refresh()->status)->toBe(SessionStatus::Closed);
    expect(fn () => app(CloseSession::class)->handle($this->session, $this->a['trainerUser']))->toThrow(BusinessRuleException::class);
});

it('lets the trainer set or correct attendance manually (single record)', function () {
    $mark = app(MarkAttendance::class);
    $mark->handle($this->session, $this->a['student']->id, AttendanceStatus::Excused, $this->a['trainerUser']);
    $mark->handle($this->session, $this->a['student']->id, AttendanceStatus::Present, $this->a['trainerUser']);
    $rows = Attendance::where('student_id', $this->a['student']->id)->get();
    expect($rows)->toHaveCount(1)->and($rows[0]->status)->toBe(AttendanceStatus::Present)->and($rows[0]->method)->toBe(AttendanceMethod::Manual);

    $future = $this->a['group']->sessions()->where('date', '>', '2026-12-19')->first();
    expect(fn () => $mark->handle($future, $this->a['student']->id, AttendanceStatus::Present, $this->a['trainerUser']))->toThrow(BusinessRuleException::class);
});
