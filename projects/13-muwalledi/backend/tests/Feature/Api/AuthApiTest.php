<?php

use Laravel\Sanctum\Sanctum;

it('logs a collector in with phone + password and returns his lines', function () {
    $c = collector(['phone' => '0591111111']);
    line($c);

    $res = $this->postJson('/api/v1/auth/login', ['phone' => '0591111111', 'password' => 'password'])->assertOk();

    expect($res->json('token'))->toBeString()->and($res->json('user.role'))->toBe('collector')
        ->and($res->json('user.lines'))->toHaveCount(1);
});

it('logs a subscriber in and returns his subscriber id', function () {
    $s = subscriber();
    subscriberUser($s, ['phone' => '0592222222']);

    $this->postJson('/api/v1/auth/login', ['phone' => '0592222222', 'password' => 'password'])
        ->assertOk()->assertJsonPath('user.role', 'subscriber')->assertJsonPath('user.subscriber_id', $s->id);
});

it('rejects wrong passwords, disabled accounts and dashboard-only roles with the error shape', function () {
    collector(['phone' => '0593333333']);
    collector(['phone' => '0594444444', 'is_active' => false]);
    admin(['phone' => '0595555555']);

    $this->postJson('/api/v1/auth/login', ['phone' => '0593333333', 'password' => 'nope'])->assertStatus(422)->assertJsonStructure(['message', 'errors' => ['phone']]);
    $this->postJson('/api/v1/auth/login', ['phone' => '0594444444', 'password' => 'password'])->assertStatus(422);
    $this->postJson('/api/v1/auth/login', ['phone' => '0595555555', 'password' => 'password'])->assertStatus(422);
});

it('returns Arabic messages for the app (ar) and English on request', function () {
    collector(['phone' => '0593333333']);
    $ar = $this->postJson('/api/v1/auth/login', ['phone' => '0593333333', 'password' => 'x'], ['Accept-Language' => 'ar'])->json('message');
    $en = $this->postJson('/api/v1/auth/login', ['phone' => '0593333333', 'password' => 'x'], ['Accept-Language' => 'en'])->json('message');

    expect($ar)->toContain('كلمة المرور')->and($en)->toContain('password');
});

it('requires a token and logs out', function () {
    $this->getJson('/api/v1/auth/me')->assertUnauthorized();
    $c = collector();
    $token = $c->createToken('t')->plainTextToken;
    $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('data.role', 'collector');
    $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();
    expect($c->tokens()->count())->toBe(0);
});

it('blocks a disabled user that still has a token', function () {
    $c = collector(['is_active' => false]);
    Sanctum::actingAs($c);
    $this->getJson('/api/v1/collector/route')->assertForbidden();
});
