<?php

use App\Auth\OtpService;
use App\Enums\Role;
use App\Models\Patient;
use App\Models\User;

beforeEach(fn () => $this->s = clinicSetup());

it('signs a doctor in with phone + password and returns the doctor profile', function () {
    $r = $this->postJson('/api/v1/auth/login', ['phone' => $this->s['doctorUser']->phone, 'password' => 'password'])->assertOk();
    expect($r->json('token'))->toBeString()->and($r->json('user.roles'))->toBe(['doctor'])
        ->and($r->json('user.doctor.id'))->toBe($this->s['doctor']->id);
});

it('rejects wrong passwords and dashboard-only roles in the app', function () {
    $this->postJson('/api/v1/auth/login', ['phone' => $this->s['doctorUser']->phone, 'password' => 'nope'])->assertStatus(422)->assertJsonValidationErrors('phone');
    $this->postJson('/api/v1/auth/login', ['phone' => $this->s['reception']->phone, 'password' => 'password'])->assertStatus(422)
        ->assertJsonPath('errors.phone.0', __('eyadati.errors.inactive_account'));
});

it('patients sign in by OTP (demo code 123456), creating the account and linking earlier bookings', function () {
    $p = Patient::factory()->create(['clinic_id' => $this->s['clinic']->id, 'phone' => '0597777777', 'name' => 'هالة']);
    $this->postJson('/api/v1/auth/otp/request', ['phone' => '0597777777'])->assertOk()->assertJsonPath('demo_code', '123456');
    $r = $this->postJson('/api/v1/auth/otp/verify', ['phone' => '0597777777', 'code' => '123456'])->assertOk();
    $user = User::query()->where('phone', '0597777777')->first();
    expect($user->isPatient())->toBeTrue()->and($user->name)->toBe('هالة')->and($p->refresh()->user_id)->toBe($user->id)
        ->and($r->json('user.roles'))->toBe(['patient']);
});

it('rejects a wrong OTP, locks after 5 attempts, and refuses OTP for staff numbers', function () {
    $this->postJson('/api/v1/auth/otp/request', ['phone' => '0598888888'])->assertOk();
    $this->postJson('/api/v1/auth/otp/verify', ['phone' => '0598888888', 'code' => '000000'])->assertStatus(422)->assertJsonValidationErrors('code');

    // 5 wrong attempts lock the code (checked on the service: the HTTP route is also rate-limited to 5/min per phone)
    $otp = app(OtpService::class);
    $otp->issue('0598888889');
    for ($i = 0; $i < 5; $i++) {
        expect($otp->verify('0598888889', '000000'))->toBeFalse();
    }
    expect($otp->verify('0598888889', '123456'))->toBeFalse();

    $this->postJson('/api/v1/auth/otp/request', ['phone' => $this->s['admin']->phone])->assertOk();
    $this->postJson('/api/v1/auth/otp/verify', ['phone' => $this->s['admin']->phone, 'code' => '123456'])->assertStatus(422)
        ->assertJsonPath('errors.phone.0', __('eyadati.errors.otp_staff'));
});

it('validates the phone format', function () {
    $this->postJson('/api/v1/auth/otp/request', ['phone' => '12345'])->assertStatus(422)->assertJsonValidationErrors('phone');
});

it('returns me and logs out', function () {
    $token = $this->postJson('/api/v1/auth/login', ['phone' => $this->s['doctorUser']->phone, 'password' => 'password'])->json('token');
    $this->withToken($token)->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.id', $this->s['doctorUser']->id);
    $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();
    $this->app['auth']->forgetGuards();
    $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
});

it('answers in English when asked', function () {
    $this->postJson('/api/v1/auth/login', ['phone' => '0590000000', 'password' => 'x'], ['Accept-Language' => 'en'])
        ->assertJsonPath('errors.phone.0', 'Wrong phone number or password.');
});

it('requires authentication for protected endpoints', function () {
    $this->getJson('/api/v1/me/queue')->assertUnauthorized();
    $this->postJson('/api/v1/doctor/queue/next')->assertUnauthorized();
});

it('exposes the realtime settings (polling fallback every 15 s)', function () {
    $this->getJson('/api/v1/realtime')->assertOk()->assertJsonPath('poll_seconds', 15)->assertJsonPath('event', 'queue.changed');
    expect(Role::appRoles())->toBe(['doctor', 'patient']);
});
