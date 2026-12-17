<?php

use App\Enums\Role;

it('logs in by phone and returns a token with role and links', function () {
    $u = memberUser();
    $res = $this->postJson('/api/v1/auth/login', ['phone' => $u->phone, 'password' => 'password'])->assertOk();
    expect($res->json('token'))->toBeString()->and($res->json('user.roles'))->toBe(['member'])
        ->and($res->json('user.member_id'))->toBe($u->member->id);
    $this->withToken($res->json('token'))->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.phone', $u->phone);
});

it('rejects wrong passwords and disabled accounts with Arabic messages', function () {
    $u = userWithRole(Role::Reception);
    $this->withHeader('Accept-Language', 'ar')->postJson('/api/v1/auth/login', ['phone' => $u->phone, 'password' => 'nope'])
        ->assertStatus(422)->assertJsonPath('errors.phone.0', __('liyaqa.errors.invalid_credentials', [], 'ar'));
    $u->update(['is_active' => false]);
    $this->postJson('/api/v1/auth/login', ['phone' => $u->phone, 'password' => 'password'])->assertStatus(422);
});

it('answers in English when asked and requires auth', function () {
    $this->getJson('/api/v1/me')->assertUnauthorized();
    $u = userWithRole(Role::Reception);
    $this->withHeader('Accept-Language', 'en')->postJson('/api/v1/auth/login', ['phone' => $u->phone, 'password' => 'x'])
        ->assertJsonPath('errors.phone.0', 'Wrong phone number or password.');
});

it('logs out by revoking the current token', function () {
    $u = memberUser();
    $token = $this->postJson('/api/v1/auth/login', ['phone' => $u->phone, 'password' => 'password'])->json('token');
    $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();
    expect($u->tokens()->count())->toBe(0);
});
