<?php

use App\Enums\Role;
use App\Models\User;

it('logs in by phone and returns a token with the role and pharmacy', function () {
    $p = pharmacy();
    $u = pharmacist($p);
    $res = $this->postJson('/api/v1/auth/login', ['phone' => $u->phone, 'password' => 'password'])->assertOk();
    expect($res->json('user.role'))->toBe('pharmacist')->and($res->json('user.pharmacy.id'))->toBe($p->id)->and($res->json('token'))->not->toBeEmpty();
});

it('rejects a wrong password with the standard error shape', function () {
    $u = patient();
    $this->postJson('/api/v1/auth/login', ['phone' => $u->phone, 'password' => 'nope'])
        ->assertStatus(422)->assertJsonStructure(['message', 'errors' => ['phone']]);
});

it('rejects disabled accounts and staff without a pharmacy', function () {
    $u = patient();
    $u->update(['is_active' => false]);
    $this->postJson('/api/v1/auth/login', ['phone' => $u->phone, 'password' => 'password'])->assertStatus(422);
    $orphan = userWithRole(Role::Pharmacist);
    $this->postJson('/api/v1/auth/login', ['phone' => $orphan->phone, 'password' => 'password'])->assertStatus(422);
});

it('lets patients register themselves (patient role only)', function () {
    $res = $this->postJson('/api/v1/auth/register', ['name' => 'مريض جديد', 'phone' => '0599111222', 'password' => 'secret123'])->assertCreated();
    expect($res->json('user.role'))->toBe('patient')->and(User::where('phone', '0599111222')->sole()->isPatient())->toBeTrue();
    $this->postJson('/api/v1/auth/register', ['name' => 'x', 'phone' => '0599111222', 'password' => 'secret123'])->assertStatus(422);
    $this->postJson('/api/v1/auth/register', ['name' => 'x', 'phone' => '123', 'password' => 'secret123'])->assertStatus(422)->assertJsonValidationErrors('phone');
});

it('returns me and logs out', function () {
    $u = patient();
    $token = $u->createToken('t')->plainTextToken;
    $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('data.phone', $u->phone);
    $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();
    expect($u->tokens()->count())->toBe(0);
});

it('answers in English when asked', function () {
    $u = patient();
    $res = $this->withHeader('Accept-Language', 'en')->postJson('/api/v1/auth/login', ['phone' => $u->phone, 'password' => 'bad']);
    expect($res->json('errors.phone.0'))->toBe('Wrong phone number or password.');
});
