<?php

use App\Auth\OtpService;
use App\Enums\Role;
use App\Models\User;

it('signs a new donor up by OTP and reports the missing profile', function () {
    $this->postJson('/api/v1/auth/otp/request', ['phone' => '0599123456'])
        ->assertOk()->assertJsonPath('demo_code', '123456');

    $res = $this->postJson('/api/v1/auth/otp/verify', ['phone' => '0599123456', 'code' => '123456'])
        ->assertOk()->assertJsonPath('user.roles', ['donor'])->assertJsonPath('user.has_donor_profile', false);

    $this->withToken($res->json('token'))->getJson('/api/v1/me')->assertOk()->assertJsonPath('user', null)
        ->assertJsonPath('data.phone', '0599123456');
    expect(User::query()->where('phone', '0599123456')->first()->isDonor())->toBeTrue();
});

it('rejects a wrong OTP and locks the code after five attempts', function () {
    $this->postJson('/api/v1/auth/otp/request', ['phone' => '0599123456']);
    $this->postJson('/api/v1/auth/otp/verify', ['phone' => '0599123456', 'code' => '000000'])
        ->assertUnprocessable()->assertJsonValidationErrors('code');

    $otp = app(OtpService::class);
    foreach (range(1, 4) as $i) {
        expect($otp->verify('0599123456', '000000'))->toBeFalse();
    }
    expect($otp->verify('0599123456', '123456'))->toBeFalse(); // locked even with the right code
});

it('throttles OTP attempts per phone', function () {
    foreach (range(1, 5) as $i) {
        $this->postJson('/api/v1/auth/otp/request', ['phone' => '0599123457'])->assertOk();
    }
    $this->postJson('/api/v1/auth/otp/request', ['phone' => '0599123457'])->assertTooManyRequests();
});

it('validates phone numbers', function () {
    $this->postJson('/api/v1/auth/otp/request', ['phone' => '12345'])->assertUnprocessable()->assertJsonValidationErrors('phone');
});

it('does not let staff numbers sign in by OTP', function () {
    $h = hospitalSetup();
    $this->postJson('/api/v1/auth/otp/request', ['phone' => $h['staff']->phone]);
    $this->postJson('/api/v1/auth/otp/verify', ['phone' => $h['staff']->phone, 'code' => '123456'])
        ->assertUnprocessable()->assertJsonValidationErrors('phone');
});

it('signs hospital staff in with a password and rejects donors there', function () {
    $h = hospitalSetup();
    $this->postJson('/api/v1/auth/login', ['phone' => $h['staff']->phone, 'password' => 'password'])
        ->assertOk()->assertJsonPath('user.hospital.verified', true);
    $this->postJson('/api/v1/auth/login', ['phone' => $h['staff']->phone, 'password' => 'nope'])->assertUnprocessable();

    $d = donor();
    $this->postJson('/api/v1/auth/login', ['phone' => $d->phone, 'password' => 'password'])->assertUnprocessable();
});

it('logs out by revoking the token', function () {
    $user = asRole(Role::Donor);
    $token = $user->createToken('t')->plainTextToken;
    $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();
    expect($user->tokens()->count())->toBe(0);
});

it('requires authentication', function () {
    $this->getJson('/api/v1/donor/profile')->assertUnauthorized();
    $this->getJson('/api/v1/requests')->assertUnauthorized();
});

it('serves the public options in Arabic by default and English on request', function () {
    $this->getJson('/api/v1/options', ['Accept-Language' => 'ar'])->assertOk()->assertJsonCount(8, 'data.blood_types')
        ->assertJsonPath('data.urgency.critical', 'حرج');
    $this->getJson('/api/v1/options', ['Accept-Language' => 'en'])->assertJsonPath('data.urgency.critical', 'Critical');
});
