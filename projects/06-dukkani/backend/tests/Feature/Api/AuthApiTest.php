<?php

use App\Enums\Role;
use App\Models\Donor;

it('logs in with phone and password and returns a token and roles', function () {
    userWithRole(Role::Distributor, ['phone' => '0599111222', 'password' => 'secret-pass']);

    $res = $this->postJson('/api/v1/auth/login', ['phone' => '0599111222', 'password' => 'secret-pass', 'device_name' => 'pixel'])
        ->assertOk()->assertJsonStructure(['token', 'user' => ['id', 'name', 'phone', 'roles']]);

    expect($res->json('user.roles'))->toBe(['distributor']);
    $this->withToken($res->json('token'))->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.phone', '0599111222');
});

it('returns the donor id for donors', function () {
    $u = userWithRole(Role::Donor, ['phone' => '0599111333']);
    $donor = Donor::factory()->create(['user_id' => $u->id]);
    $this->postJson('/api/v1/auth/login', ['phone' => '0599111333', 'password' => 'password'])
        ->assertOk()->assertJsonPath('user.donor_id', $donor->id);
});

it('rejects wrong credentials with the standard error shape (in Arabic)', function () {
    userWithRole(Role::Distributor, ['phone' => '0599111222']);
    $this->postJson('/api/v1/auth/login', ['phone' => '0599111222', 'password' => 'nope'], ['Accept-Language' => 'ar'])
        ->assertStatus(422)->assertJsonStructure(['message', 'errors' => ['phone']])
        ->assertJsonPath('errors.phone.0', 'رقم الجوال أو كلمة المرور غير صحيحة.');
});

it('answers in English when asked', function () {
    $this->postJson('/api/v1/auth/login', ['phone' => '0599000000', 'password' => 'x'], ['Accept-Language' => 'en'])
        ->assertStatus(422)->assertJsonPath('errors.phone.0', 'Wrong phone number or password.');
});

it('refuses disabled accounts', function () {
    userWithRole(Role::Distributor, ['phone' => '0599222333', 'is_active' => false]);
    $this->postJson('/api/v1/auth/login', ['phone' => '0599222333', 'password' => 'password'])->assertStatus(422);
});

it('validates the login payload', function () {
    $this->postJson('/api/v1/auth/login', [])->assertStatus(422)->assertJsonValidationErrors(['phone', 'password']);
});

it('revokes the token on logout', function () {
    $user = userWithRole(Role::Distributor);
    $token = $user->createToken('t')->plainTextToken;
    $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();
    expect($user->tokens()->count())->toBe(0);
});

it('requires authentication', function () {
    $this->getJson('/api/v1/me')->assertUnauthorized();
    $this->getJson('/api/v1/distributor/points')->assertUnauthorized();
});
