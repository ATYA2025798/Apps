<?php

use App\Actions\Enrollments\EnrollStudent;
use App\Domain\Attendance\QrToken;
use App\Enums\PaymentPlan;
use App\Enums\Role;
use App\Models\Attendance;
use App\Models\Group;
use App\Models\Trainer;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->a = academy();
    $this->token = $this->a['trainerUser']->createToken('t')->plainTextToken;
    $otherUser = userWithRole(Role::Trainer);
    $this->otherGroup = Group::factory()->create(['trainer_id' => Trainer::factory()->create(['user_id' => $otherUser->id])->id, 'code' => 'G-OTHER']);
});

it('lists only my groups with counts and the next session', function () {
    $res = $this->withToken($this->token)->getJson('/api/v1/trainer/groups')->assertOk();
    expect(collect($res->json('data'))->pluck('code')->all())->toBe(['G-TEST-01'])
        ->and($res->json('data.0.students_count'))->toBe(1)
        ->and($res->json('data.0.next_session.date'))->toBe('2026-12-19');
});

it('shows sessions and the roster of my group, but not of another trainer\'s group', function () {
    $this->withToken($this->token)->getJson('/api/v1/trainer/groups/'.$this->a['group']->id.'/sessions')->assertOk()
        ->assertJsonPath('data.0.number', 1);
    $this->withToken($this->token)->getJson('/api/v1/trainer/groups/'.$this->a['group']->id.'/students')->assertOk()
        ->assertJsonPath('data.0.name', 'طالبة الاختبار');
    $this->withToken($this->token)->getJson('/api/v1/trainer/groups/'.$this->otherGroup->id.'/sessions')->assertForbidden();
    $s = $this->otherGroup->sessions()->create(['number' => 1, 'date' => '2026-12-19', 'start_time' => '16:00', 'end_time' => '18:00', 'status' => 'scheduled']);
    $this->withToken($this->token)->postJson('/api/v1/sessions/'.$s->id.'/open')->assertForbidden();
});

it('opens a session, serves rotating QR payloads, takes manual attendance and closes it', function () {
    $sid = $this->a['today']->id;
    $this->withToken($this->token)->getJson("/api/v1/sessions/{$sid}/qr")->assertStatus(422);
    $this->withToken($this->token)->postJson("/api/v1/sessions/{$sid}/open")->assertOk()->assertJsonPath('data.status', 'open');

    $qr = $this->withToken($this->token)->getJson("/api/v1/sessions/{$sid}/qr")->assertOk()
        ->assertJsonPath('rotate_seconds', 30)->assertJsonPath('ttl_seconds', 45)->assertJsonPath('enrolled_count', 1)
        ->assertHeader('Cache-Control', 'no-store, private');
    expect(app(QrToken::class)->verify($qr->json('payload'), CarbonImmutable::now()))->toBe($sid);

    $this->withToken($this->token)->withHeader('Accept-Language', 'ar')->postJson("/api/v1/sessions/{$sid}/attendance/manual", ['student_id' => $this->a['student']->id, 'status' => 'excused'])
        ->assertCreated()->assertJsonPath('data.status', 'excused')->assertJsonPath('data.method', 'manual')->assertJsonPath('data.method_label', 'يدوي');
    $this->withToken($this->token)->postJson("/api/v1/sessions/{$sid}/attendance/manual", ['student_id' => $this->a['student']->id, 'status' => 'bogus'])
        ->assertStatus(422);
    $this->withToken($this->token)->getJson("/api/v1/sessions/{$sid}/attendance")->assertOk()->assertJsonPath('data.0.status', 'excused')
        ->assertJsonPath('data.0.method_label', 'يدوي');

    $this->withToken($this->token)->postJson("/api/v1/sessions/{$sid}/close")->assertOk()->assertJsonPath('session.status', 'closed');
    expect(Attendance::count())->toBe(1);
    $this->withToken($this->token)->postJson("/api/v1/sessions/{$sid}/close")->assertStatus(422);
});

it('refuses to open a session on another day', function () {
    $future = $this->a['group']->sessions()->where('date', '>', '2026-12-19')->first();
    $this->withToken($this->token)->postJson('/api/v1/sessions/'.$future->id.'/open')->assertStatus(422)
        ->assertJsonPath('message', __('academia.session.not_today'));
});

it('lists the roster when some students have no attendance record yet', function () {
    [$late] = studentWithLogin('طالب لم يمسح بعد');
    app(EnrollStudent::class)->handle($late, $this->a['group'], PaymentPlan::Full);
    $sid = $this->a['today']->id;
    $this->withToken($this->token)->postJson("/api/v1/sessions/{$sid}/open")->assertOk();
    $this->withToken($this->token)->postJson("/api/v1/sessions/{$sid}/attendance/manual", ['student_id' => $this->a['student']->id, 'status' => 'present'])->assertCreated();

    $rows = collect($this->withToken($this->token)->getJson("/api/v1/sessions/{$sid}/attendance")->assertOk()->json('data'))->keyBy('student_id');
    expect($rows[$late->id]['status'])->toBeNull()->and($rows[$late->id]['status_label'])->toBeNull()
        ->and($rows[$this->a['student']->id]['status'])->toBe('present');
});

it('E2E: answers refusals and validation errors in Arabic, not in English', function () {
    // The app sends its locale (Accept-Language: ar); Symfony's test requests default to English.
    $this->withHeader('Accept-Language', 'ar');
    // another trainer's group → policy denial
    $this->withToken($this->token)->getJson('/api/v1/trainer/groups/'.$this->otherGroup->id.'/sessions')
        ->assertForbidden()->assertJsonPath('message', 'غير مصرّح لك بهذا الإجراء.');
    // a trainer token on the student-only scan endpoint
    $this->withToken($this->token)->postJson('/api/v1/attendance/scan', ['payload' => 'x'])
        ->assertForbidden()->assertJsonPath('message', 'غير مصرّح لك بهذا الإجراء.');
    switchUser();
    $this->withToken('nope')->getJson('/api/v1/me')->assertUnauthorized()->assertJsonPath('message', 'يجب تسجيل الدخول أولاً.');
    switchUser();
    $this->withToken($this->token)->postJson('/api/v1/sessions/'.$this->a['today']->id.'/attendance/manual', [])
        ->assertStatus(422)->assertJsonPath('errors.student_id.0', 'حقل الطالب مطلوب.');
});
