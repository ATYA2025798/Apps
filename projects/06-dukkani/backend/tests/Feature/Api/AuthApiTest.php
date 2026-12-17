<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('logs in by phone and returns a token with role, shop and permissions', function () {
    $s = store();
    $res = $this->postJson('/api/v1/auth/login', ['phone' => $s['cashier']->phone, 'password' => 'password'])->assertOk();

    expect($res->json('token'))->toBeString()
        ->and($res->json('user.role'))->toBe('cashier')
        ->and($res->json('user.shop.name'))->toBe($s['shop']->name)
        ->and($res->json('user.shop.has_owner_pin'))->toBeTrue()
        ->and($res->json('user.permissions.view_reports'))->toBeFalse()
        ->and($res->json('user.permissions.view_cost'))->toBeFalse();

    $this->withToken($res->json('token'))->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('data.role', 'cashier');
});

it('rejects a wrong password with the standard error shape', function () {
    $s = store();
    $this->postJson('/api/v1/auth/login', ['phone' => $s['owner']->phone, 'password' => 'nope'])
        ->assertStatus(422)->assertJsonStructure(['message', 'errors' => ['phone']]);
});

it('rejects disabled accounts and users without a shop or role', function () {
    $s = store();
    $s['cashier']->update(['is_active' => false]);
    $this->postJson('/api/v1/auth/login', ['phone' => $s['cashier']->phone, 'password' => 'password'])->assertStatus(422);
    $orphan = User::factory()->create(['password' => Hash::make('password')]);
    $this->postJson('/api/v1/auth/login', ['phone' => $orphan->phone, 'password' => 'password'])->assertStatus(422);
});

it('blocks a disabled user even with an existing token', function () {
    $s = store();
    $token = $s['cashier']->createToken('t')->plainTextToken;
    $s['cashier']->update(['is_active' => false]);
    $this->withToken($token)->getJson('/api/v1/auth/me')->assertForbidden();
});

it('requires authentication', function () {
    $this->getJson('/api/v1/sync/catalog')->assertUnauthorized();
});

it('logs out by revoking the current token', function () {
    $s = store();
    $token = $s['owner']->createToken('t')->plainTextToken;
    $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();
    expect($s['owner']->tokens()->count())->toBe(0);
});

it('verifies the owner PIN for an online over-limit sale', function () {
    $s = store();
    $this->actingAs($s['cashier'], 'sanctum');
    $this->postJson('/api/v1/auth/verify-pin', ['pin' => '1234'])->assertOk()->assertJson(['valid' => true]);
    $this->postJson('/api/v1/auth/verify-pin', ['pin' => '0000'])->assertOk()->assertJson(['valid' => false]);
});

it('answers in English when the app asks for it', function () {
    $s = store();
    $this->withHeader('Accept-Language', 'en')
        ->postJson('/api/v1/auth/login', ['phone' => $s['owner']->phone, 'password' => 'x'])
        ->assertStatus(422)->assertJsonPath('errors.phone.0', 'Wrong phone number or password.');
});
