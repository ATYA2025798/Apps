<?php

use App\Enums\Role;

beforeEach(fn () => $this->a = academy());

it('logs in a student and a trainer with phone + password and returns the role', function (string $who, string $role) {
    $user = $this->a[$who];
    $res = $this->postJson('/api/v1/auth/login', ['phone' => $user->phone, 'password' => 'password', 'device_name' => 'pixel'])
        ->assertOk()->assertJsonPath('user.role', $role)->assertJsonStructure(['token', 'user' => ['id', 'name', 'phone', 'roles']]);
    $this->withToken($res->json('token'))->getJson('/api/v1/me')->assertOk()->assertJsonPath('user', null)->assertJsonPath('data.phone', $user->phone);
})->with([['studentUser', 'student'], ['trainerUser', 'trainer']]);

it('rejects a wrong password, inactive accounts and dashboard-only roles', function () {
    $this->postJson('/api/v1/auth/login', ['phone' => $this->a['studentUser']->phone, 'password' => 'nope'])
        ->assertStatus(422)->assertJsonPath('errors.phone.0', __('academia.auth.failed'));

    $this->postJson('/api/v1/auth/login', ['phone' => $this->a['registrar']->phone, 'password' => 'password'])
        ->assertStatus(422)->assertJsonPath('errors.phone.0', __('academia.auth.no_app_access'));

    $this->a['studentUser']->update(['is_active' => false]);
    $this->postJson('/api/v1/auth/login', ['phone' => $this->a['studentUser']->phone, 'password' => 'password'])
        ->assertStatus(422)->assertJsonPath('errors.phone.0', __('academia.auth.inactive'));
});

it('validates the login payload in the standard error shape', function () {
    $this->postJson('/api/v1/auth/login', [])->assertStatus(422)->assertJsonStructure(['message', 'errors' => ['phone', 'password']]);
});

it('answers in English when asked', function () {
    $this->withHeader('Accept-Language', 'en')
        ->postJson('/api/v1/auth/login', ['phone' => $this->a['studentUser']->phone, 'password' => 'nope'])
        ->assertJsonPath('errors.phone.0', 'Wrong phone number or password.');
});

it('logs out by revoking the current token', function () {
    $token = $this->a['studentUser']->createToken('t')->plainTextToken;
    $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();
    expect($this->a['studentUser']->tokens()->count())->toBe(0);
});

it('changes the password after checking the current one', function () {
    $token = $this->a['studentUser']->createToken('t')->plainTextToken;
    $this->withToken($token)->postJson('/api/v1/me/password', ['current_password' => 'bad', 'password' => 'newpass1', 'password_confirmation' => 'newpass1'])->assertStatus(422);
    $this->withToken($token)->postJson('/api/v1/me/password', ['current_password' => 'password', 'password' => 'newpass1', 'password_confirmation' => 'newpass1'])->assertOk();
    $this->postJson('/api/v1/auth/login', ['phone' => $this->a['studentUser']->phone, 'password' => 'newpass1'])->assertOk();
});

it('requires authentication on private endpoints', function (string $method, string $uri) {
    $this->json($method, $uri)->assertUnauthorized();
})->with([['GET', '/api/v1/me'], ['GET', '/api/v1/me/enrollments'], ['POST', '/api/v1/attendance/scan'], ['GET', '/api/v1/trainer/groups']]);

it('keeps students and trainers on their own endpoints', function () {
    $student = $this->a['studentUser']->createToken('t')->plainTextToken;
    $trainer = $this->a['trainerUser']->createToken('t')->plainTextToken;
    $this->withToken($student)->getJson('/api/v1/trainer/groups')->assertForbidden();
    switchUser();
    $this->withToken($trainer)->getJson('/api/v1/me/enrollments')->assertForbidden();
    expect(userWithRole(Role::Admin)->isAdmin())->toBeTrue();
});
