<?php

use App\Actions\Certificates\IssueCertificate;
use App\Actions\Payments\RecordPayment;
use App\Actions\Sessions\OpenSession;
use App\Domain\Attendance\QrToken;
use App\Enums\PaymentMethod;
use App\Models\Attendance;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->a = academy();
    $this->token = $this->a['studentUser']->createToken('t')->plainTextToken;
});

it('lists my enrollments with attendance and certificate progress', function () {
    $this->a['group']->sessions()->limit(2)->get()->each(function ($s, $i) {
        $s->update(['status' => 'closed']);
        Attendance::create(['group_session_id' => $s->id, 'student_id' => $this->a['student']->id, 'status' => $i ? 'absent' : 'present', 'method' => 'manual']);
    });
    $this->withToken($this->token)->getJson('/api/v1/me/enrollments')->assertOk()
        ->assertJsonPath('data.0.group.code', 'G-TEST-01')
        ->assertJsonPath('data.0.held_sessions', 2)
        ->assertJsonPath('data.0.attendance_pct', 50)
        ->assertJsonPath('data.0.balance_minor', 60000)
        ->assertJsonPath('data.0.certificate_eligible', false)
        ->assertJsonPath('data.0.certificate_blockers', ['in_progress', 'attendance', 'payment']);
});

it('shows my upcoming schedule starting today with my attendance', function () {
    $res = $this->withToken($this->token)->getJson('/api/v1/me/schedule?days=7')->assertOk();
    expect($res->json('data.0.date'))->toBe('2026-12-19')
        ->and($res->json('data.0.group.course_title'))->toBe('دورة الاختبار')
        ->and($res->json('data.0.my_attendance'))->toBeNull()
        ->and(count($res->json('data')))->toBe(4); // Sat 19, Mon 21, Wed 23, Sat 26
});

it('scans the QR and reports the result in Arabic', function () {
    $session = app(OpenSession::class)->handle($this->a['today'], $this->a['trainerUser']);
    $payload = app(QrToken::class)->issue($session->id, CarbonImmutable::now())->payload;
    $this->withToken($this->token)->postJson('/api/v1/attendance/scan', ['payload' => $payload])
        ->assertCreated()->assertJsonPath('message', __('academia.qr.recorded'))
        ->assertJsonPath('attendance.status', 'present')->assertJsonPath('session.id', $session->id);
    $this->withToken($this->token)->postJson('/api/v1/attendance/scan', [])->assertStatus(422)->assertJsonValidationErrors('payload');
});

it('lists my installments and certificates only', function () {
    [, $otherUser] = studentWithLogin('آخر');
    app(RecordPayment::class)->handle($this->a['enrollment']->installments[0], PaymentMethod::Cash, $this->a['registrar']);
    $this->a['group']->sessions()->limit(2)->get()->each(function ($s) {
        $s->update(['status' => 'closed']);
        Attendance::create(['group_session_id' => $s->id, 'student_id' => $this->a['student']->id, 'status' => 'present', 'method' => 'manual']);
    });
    $this->a['group']->update(['status' => 'finished']);
    $c = app(IssueCertificate::class)->handle($this->a['enrollment']->refresh(), $this->a['registrar']);

    $this->withToken($this->token)->getJson('/api/v1/me/installments')->assertOk()
        ->assertJsonPath('data.0.state', 'paid')->assertJsonPath('data.0.receipt_no', 'RC-2026-000001')->assertJsonPath('data.0.amount_label', '600.00 ₪');
    $this->withToken($this->token)->getJson('/api/v1/me/certificates')->assertOk()
        ->assertJsonPath('data.0.serial', $c->serial)->assertJsonPath('data.0.revoked', false)
        ->assertJsonPath('data.0.verify_url', url('/verify/'.$c->verify_token));
    $this->withToken($this->token)->get('/api/v1/me/certificates/'.$c->id.'/pdf')->assertOk()->assertHeader('Content-Type', 'application/pdf');

    $other = $otherUser->createToken('t')->plainTextToken;
    switchUser();
    $this->withToken($other)->getJson('/api/v1/me/installments')->assertOk()->assertJsonCount(0, 'data');
    $this->withToken($other)->getJson('/api/v1/me/certificates')->assertOk()->assertJsonCount(0, 'data');
    $this->withToken($other)->get('/api/v1/me/certificates/'.$c->id.'/pdf')->assertForbidden();
});

it('throttles QR scanning per student', function () {
    for ($i = 0; $i < 12; $i++) {
        $this->withToken($this->token)->postJson('/api/v1/attendance/scan', ['payload' => 'x'])->assertStatus(422);
    }
    $this->withToken($this->token)->postJson('/api/v1/attendance/scan', ['payload' => 'x'])->assertStatus(429);
});
