<?php

use App\Actions\Attendance\RecordAttendance;
use App\Enums\AttendanceStatus;
use App\Enums\Role;

it('logs a teacher in by phone and returns a token and roles', function () {
    $s = circleSetup();
    $this->postJson('/api/v1/auth/login', ['phone' => $s['teacher']->phone, 'password' => 'password'])
        ->assertOk()->assertJsonStructure(['token', 'user' => ['id', 'name', 'phone', 'roles', 'center']])
        ->assertJsonPath('user.roles.0', 'teacher');
});

it('logs a parent in', function () {
    $s = circleSetup();
    $this->postJson('/api/v1/auth/login', ['phone' => $s['parent']->phone, 'password' => 'password'])->assertOk()->assertJsonPath('user.roles.0', 'parent');
});

it('rejects wrong passwords with the standard error shape', function () {
    $s = circleSetup();
    $this->postJson('/api/v1/auth/login', ['phone' => $s['teacher']->phone, 'password' => 'nope'])
        ->assertStatus(422)->assertJsonStructure(['message', 'errors' => ['phone']]);
});

it('refuses dashboard-only roles and disabled accounts in the app', function () {
    $s = circleSetup();
    $this->postJson('/api/v1/auth/login', ['phone' => $s['manager']->phone, 'password' => 'password'])->assertStatus(422);
    $s['teacher']->update(['is_active' => false]);
    $this->postJson('/api/v1/auth/login', ['phone' => $s['teacher']->phone, 'password' => 'password'])->assertStatus(422);
});

it('returns me and logs out (token revoked)', function () {
    $s = circleSetup();
    $token = $this->postJson('/api/v1/auth/login', ['phone' => $s['parent']->phone, 'password' => 'password'])->json('token');
    $this->withToken($token)->getJson('/api/v1/me')->assertOk()->assertJsonPath('user', null)->assertJsonPath('data.phone', $s['parent']->phone);
    $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();
    app('auth')->forgetGuards();
    $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
});

it('requires authentication on protected routes', function () {
    $this->getJson('/api/v1/teacher/circle')->assertUnauthorized();
    $this->getJson('/api/v1/quran/meta')->assertUnauthorized();
});

it('serves Quran metadata with attribution', function () {
    $s = circleSetup();
    $this->actingAs($s['teacher'])->getJson('/api/v1/quran/meta')->assertOk()
        ->assertJsonCount(114, 'surahs')->assertJsonCount(604, 'pages')
        ->assertJsonPath('surahs.1.name_ar', 'البقرة')->assertJsonPath('surahs.1.ayah_count', 286)
        ->assertJsonPath('pages.21', [2, 142, 2, 145, 2])
        ->assertJsonPath('attribution', fn ($a) => str_contains($a, 'CC BY 3.0'));
});

it('lets a parent read and mark notifications', function () {
    $s = circleSetup();
    app(RecordAttendance::class)->handle($s['student'], AttendanceStatus::Absent, today(), $s['teacher']);
    $res = $this->actingAs($s['parent'])->getJson('/api/v1/notifications')->assertOk()->assertJsonPath('unread', 1)->assertJsonPath('data.0.data.kind', 'absence');
    $this->postJson('/api/v1/notifications/'.$res->json('data.0.id').'/read')->assertOk();
    $this->getJson('/api/v1/notifications')->assertJsonPath('unread', 0);
    $this->actingAs($s['teacher'])->postJson('/api/v1/notifications/'.$res->json('data.0.id').'/read')->assertNotFound();
});

it('has a role enum with five roles', fn () => expect(Role::values())->toBe(['admin', 'center_manager', 'supervisor', 'teacher', 'parent']));
