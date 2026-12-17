<?php

use App\Actions\Sessions\OpenSession;
use App\Domain\Attendance\QrToken;
use App\Enums\AttendanceMethod;
use App\Models\Course;
use App\Models\Group;
use App\Models\RegistrationRequest;
use Carbon\CarbonImmutable;

beforeEach(fn () => $this->a = academy());

it('shows the public catalog and course page without login', function () {
    Course::factory()->draft()->create(['title' => 'دورة مخفية']);
    $this->get('/')->assertRedirect('/courses');
    $this->get('/courses')->assertOk()->assertSee('دورة الاختبار')->assertDontSee('دورة مخفية')->assertSee('600.00 ₪');
    Group::factory()->create(['course_id' => $this->a['course']->id, 'trainer_id' => $this->a['trainer']->id, 'status' => 'open', 'code' => 'G-OPEN-9']);
    $this->get('/courses/'.$this->a['course']->slug)->assertOk()->assertSee('G-OPEN-9')->assertDontSee('G-TEST-01')->assertSee(__('public.course.register'));
});

it('accepts a pre-registration and updates a repeat instead of duplicating it', function () {
    $url = '/courses/'.$this->a['course']->slug.'/register';
    $this->post($url, ['name' => 'سلمى الزين', 'phone' => '0599123456', 'city' => 'غزة'])->assertRedirect()->assertSessionHas('status');
    $this->post($url, ['name' => 'سلمى الزين', 'phone' => '0599123456', 'message' => 'مساءً'])->assertRedirect();
    expect(RegistrationRequest::count())->toBe(1)->and(RegistrationRequest::first()->message)->toBe('مساءً');
});

it('validates the form and blocks bots via the honeypot', function () {
    $url = '/courses/'.$this->a['course']->slug.'/register';
    $this->post($url, ['name' => 'س', 'phone' => '123'])->assertSessionHasErrors(['name', 'phone']);
    $this->post($url, ['name' => 'سلمى', 'phone' => '0599123456', 'website' => 'spam'])->assertSessionHasErrors('website');
    expect(RegistrationRequest::count())->toBe(0);
});

it('hides the honeypot in place without an off-screen offset that widens the RTL page', function () {
    $html = $this->get('/courses/'.$this->a['course']->slug)->assertOk()->assertSee('name="website"', false)->getContent();
    preg_match('/\.hp\s*\{([^}]*)\}/', $html, $m);
    expect($m[1] ?? '')->toContain('clip-path:inset(50%)')->toContain('width:1px')
        ->not->toMatch('/(left|right)\s*:\s*-\d{3,}px/')
        ->and($html)->not->toMatch('/-9999px/');
});

it('labels attendance methods in Arabic, never with the raw code', function () {
    expect(AttendanceMethod::Qr->label('ar'))->toBe('مسح رمز QR')
        ->and(AttendanceMethod::Qr->label('en'))->toBe('QR scan');
});

it('returns 404 for an unknown certificate token', function () {
    $this->get('/verify/not-a-real-token')->assertNotFound()->assertSee(__('academia.certificate.not_found'));
});

it('serves the full-screen QR display and its frames to the session trainer only', function () {
    $s = app(OpenSession::class)->handle($this->a['today'], $this->a['trainerUser']);
    $this->get('/live/'.$s->id)->assertRedirect('/admin/login');

    $this->actingAs($this->a['trainerUser']);
    $this->get('/live/'.$s->id)->assertOk()->assertSee('دورة الاختبار');
    $frame = $this->getJson('/live/'.$s->id.'/frame')->assertOk()->assertJsonPath('open', true)->assertJsonPath('enrolled', 1);
    expect($frame->json('svg'))->toStartWith('<svg');
    $this->getJson('/live/'.$s->id.'/frame?fresh=0')->assertOk()->assertJsonMissingPath('svg');

    $this->actingAs($this->a['registrar']);
    $this->get('/live/'.$s->id)->assertForbidden();
});

it('issues a QR on the display that the scan endpoint accepts', function () {
    $s = app(OpenSession::class)->handle($this->a['today'], $this->a['trainerUser']);
    $payload = app(QrToken::class)->issue($s->id, CarbonImmutable::now())->payload;
    $this->withToken($this->a['studentUser']->createToken('t')->plainTextToken)
        ->postJson('/api/v1/attendance/scan', ['payload' => $payload])->assertCreated();
});

it('E2E: the hall screen subtitle has no dangling separator when the session has no topic', function () {
    $s = app(OpenSession::class)->handle($this->a['today'], $this->a['trainerUser']);
    $s->update(['topic' => null]);
    $this->actingAs($this->a['trainerUser']);
    $this->get('/live/'.$s->id)->assertOk()->assertSee('G-TEST-01 · قاعة 1</div>', false);
});
