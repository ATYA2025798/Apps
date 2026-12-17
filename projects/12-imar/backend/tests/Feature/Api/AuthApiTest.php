<?php

use App\Actions\Cases\IssueAccessCode;
use App\Exceptions\BusinessRuleException;
use Laravel\Sanctum\Sanctum;

beforeEach(fn () => $this->w = imar());

it('signs an engineer in with phone and password and returns his areas', function () {
    $r = $this->postJson('/api/v1/auth/login', ['phone' => '0590000004', 'password' => 'password', 'device_name' => 'pixel'])
        ->assertOk()->assertJsonPath('user.roles.0', 'engineer')->assertJsonPath('user.areas.0.code', 'NOR');
    $token = $r->json('token');

    $this->withToken($token)->getJson('/api/v1/me')->assertOk()->assertJsonPath('user', null)->assertJsonPath('data.phone', '0590000004');
    $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();
    expect($this->w['engineer']->tokens()->count())->toBe(0);
});

it('rejects wrong passwords, inactive accounts and non-field roles', function () {
    $this->postJson('/api/v1/auth/login', ['phone' => '0590000004', 'password' => 'nope'])->assertStatus(422)->assertJsonValidationErrors('phone');
    $this->postJson('/api/v1/auth/login', ['phone' => $this->w['admin']->phone, 'password' => 'password'])->assertStatus(422);
    $this->w['engineer']->update(['is_active' => false]);
    $this->postJson('/api/v1/auth/login', ['phone' => '0590000004', 'password' => 'password'])->assertStatus(422);
});

it('answers in Arabic (the app sends Accept-Language: ar) and in English on request', function () {
    // (Symfony's test client always sends "en-us" unless told otherwise, so the header is explicit here.)
    $this->postJson('/api/v1/auth/login', ['phone' => '0590000004', 'password' => 'x'], ['Accept-Language' => 'ar'])->assertJsonPath('errors.phone.0', 'رقم الجوال أو كلمة المرور غير صحيحة.');
    $this->postJson('/api/v1/auth/login', ['phone' => '0590000004', 'password' => 'x'], ['Accept-Language' => 'en'])
        ->assertJsonPath('errors.phone.0', 'Wrong phone number or password.');
});

it('requires a token and the engineer role for field endpoints', function () {
    $this->getJson('/api/v1/field/areas')->assertUnauthorized();
    Sanctum::actingAs($this->w['reviewer']);
    $this->getJson('/api/v1/field/areas')->assertForbidden();
    Sanctum::actingAs($this->w['partnerUser']);
    $this->getJson('/api/v1/field/buildings')->assertForbidden();
});

it('signs a home owner in with file number + access code; the token opens only the owner portal', function () {
    $case = submitAssessment($this->w['engineer'], building($this->w['north']))->unit->case;
    $code = app(IssueAccessCode::class)->handle($case, $this->w['admin']);

    $this->postJson('/api/v1/owner/login', ['file_number' => $case->file_number, 'access_code' => '000000'])->assertStatus(422);
    $token = $this->postJson('/api/v1/owner/login', ['file_number' => strtolower($case->file_number), 'access_code' => $code])
        ->assertOk()->assertJsonPath('case.file_number', $case->file_number)->json('token');

    $this->withToken($token)->getJson('/api/v1/owner/case')->assertOk();
    $this->withToken($token)->getJson('/api/v1/field/areas')->assertForbidden();
    $this->withToken($token)->getJson('/api/v1/me')->assertForbidden();
});

it('an engineer token cannot open the owner portal', function () {
    Sanctum::actingAs($this->w['engineer']);
    $this->getJson('/api/v1/owner/case')->assertForbidden();
});

it('a new access code signs the owner out and the old code stops working', function () {
    $case = submitAssessment($this->w['engineer'], building($this->w['north']))->unit->case;
    $old = app(IssueAccessCode::class)->handle($case, $this->w['admin']);
    $this->postJson('/api/v1/owner/login', ['file_number' => $case->file_number, 'access_code' => $old])->assertOk();
    $new = app(IssueAccessCode::class)->handle($case->fresh(), $this->w['reviewer']);

    expect($case->tokens()->count())->toBe(0);
    $this->postJson('/api/v1/owner/login', ['file_number' => $case->file_number, 'access_code' => $old])->assertStatus(422);
    $this->postJson('/api/v1/owner/login', ['file_number' => $case->file_number, 'access_code' => $new])->assertOk();
    expect(fn () => app(IssueAccessCode::class)->handle($case, $this->w['reviewerSouth']))->toThrow(BusinessRuleException::class);
});

it('throttles owner login guessing per file number', function () {
    $case = submitAssessment($this->w['engineer'], building($this->w['north']))->unit->case;
    app(IssueAccessCode::class)->handle($case, $this->w['admin']);
    foreach (range(1, 10) as $i) {
        $this->postJson('/api/v1/owner/login', ['file_number' => $case->file_number, 'access_code' => (string) (100000 + $i)], ['REMOTE_ADDR' => '10.0.0.'.$i]);
    }
    $this->postJson('/api/v1/owner/login', ['file_number' => $case->file_number, 'access_code' => '123'], ['REMOTE_ADDR' => '10.0.1.1'])->assertStatus(429);
});
