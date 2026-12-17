<?php

use Laravel\Sanctum\Sanctum;

beforeEach(fn () => $this->s = shop());

it('signs a technician in and returns a token', function () {
    $r = $this->postJson('/api/v1/auth/login', ['phone' => $this->s['tech']->phone, 'password' => 'password'])->assertOk();
    expect($r->json('token'))->toBeString()->and($r->json('user.role'))->toBe('technician');

    $this->withToken($r->json('token'))->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.id', $this->s['tech']->id);
    $this->withToken($r->json('token'))->postJson('/api/v1/auth/logout')->assertOk();
    expect($this->s['tech']->tokens()->count())->toBe(0);
});

it('rejects wrong passwords with an Arabic message', function () {
    $this->postJson('/api/v1/auth/login', ['phone' => $this->s['tech']->phone, 'password' => 'nope'], ['Accept-Language' => 'ar'])
        ->assertStatus(422)->assertJsonPath('errors.phone.0', 'رقم الجوال أو كلمة المرور غير صحيحة.');
});

it('answers in English when the app asks for it', function () {
    $this->postJson('/api/v1/auth/login', ['phone' => $this->s['tech']->phone, 'password' => 'nope'], ['Accept-Language' => 'en'])
        ->assertStatus(422)->assertJsonPath('errors.phone.0', 'Wrong phone number or password.');
});

it('keeps front desk and disabled accounts out of the technician app', function () {
    $this->postJson('/api/v1/auth/login', ['phone' => $this->s['owner']->phone, 'password' => 'password'])->assertStatus(422);
    $this->postJson('/api/v1/auth/login', ['phone' => $this->s['reception']->phone, 'password' => 'password'])->assertStatus(422);
    $this->s['tech2']->update(['is_active' => false]);
    $this->postJson('/api/v1/auth/login', ['phone' => $this->s['tech2']->phone, 'password' => 'password'])->assertStatus(422);
});

it('requires a token for protected endpoints', function () {
    $this->getJson('/api/v1/tech/tickets')->assertUnauthorized();
    $this->getJson('/api/v1/me')->assertUnauthorized()->assertJsonStructure(['message']);
});

it('refuses technician endpoints to a front-desk token', function () {
    Sanctum::actingAs($this->s['reception']);
    $this->getJson('/api/v1/tech/tickets')->assertForbidden();
});
