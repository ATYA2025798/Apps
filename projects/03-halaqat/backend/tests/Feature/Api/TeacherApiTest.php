<?php

use App\Models\Attendance;
use App\Models\Recitation;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->s = circleSetup();
    $this->actingAs($this->s['teacher'])->withHeader('Accept-Language', 'ar');
});

it('returns the teacher circle with students and today\'s state', function () {
    recite($this->s['student'], ['grade' => 4]);
    $this->postJson('/api/v1/teacher/attendance/batch', ['items' => [[
        'client_uuid' => (string) Str::uuid(), 'student_id' => $this->s['student']->id, 'date' => today('Asia/Gaza')->toDateString(), 'status' => 'present',
    ]]])->assertOk();

    $res = $this->getJson('/api/v1/teacher/circle')->assertOk()
        ->assertJsonCount(1, 'circles')
        ->assertJsonPath('circles.0.name', $this->s['circle']->name)
        ->assertJsonCount(2, 'circles.0.students');
    $st = collect($res->json('circles.0.students'))->firstWhere('id', $this->s['student']->id);
    expect($st['today_attendance'])->toBe('present')
        ->and($st['last_recitation']['range_label'])->toBe('البقرة 1 – البقرة 141')
        ->and($st['pages'])->toBe(['memorized' => 20, 'due' => 0, 'weak' => 0]);
});

it('records a recitation (201) and is idempotent on repeat (200)', function () {
    $payload = recitationPayload($this->s['student']);
    $this->postJson('/api/v1/teacher/recitations', $payload)->assertCreated()
        ->assertJsonPath('data.pages', ['from' => 2, 'to' => 21, 'count' => 20])
        ->assertJsonPath('data.range_label', 'البقرة 1 – البقرة 141');
    $this->postJson('/api/v1/teacher/recitations', $payload)->assertOk();
    expect(Recitation::count())->toBe(1);
});

it('validates recitation input', function (array $over, string $field) {
    $this->postJson('/api/v1/teacher/recitations', recitationPayload($this->s['student'], $over))
        ->assertStatus(422)->assertJsonValidationErrors($field);
})->with([
    'no uuid' => [['client_uuid' => 'x'], 'client_uuid'],
    'bad type' => [['type' => 'tilawa'], 'type'],
    'grade 7' => [['grade' => 7], 'grade'],
    'surah 0' => [['from_surah' => 0], 'from_surah'],
    'ayah beyond surah' => [['to_surah' => 1, 'from_surah' => 1, 'to_ayah' => 8], 'rule'],
    'reversed' => [['from_ayah' => 200, 'to_ayah' => 10], 'rule'],
]);

it('forbids recording for a student outside the teacher circle', function () {
    $this->postJson('/api/v1/teacher/recitations', recitationPayload(foreignStudent()))->assertForbidden();
});

it('syncs a recitation batch with per-item results', function () {
    $ok = recitationPayload($this->s['student']);
    $res = $this->postJson('/api/v1/teacher/recitations/batch', ['items' => [
        $ok,
        $ok,
        recitationPayload(foreignStudent()),
        recitationPayload($this->s['other'], ['from_ayah' => 200, 'to_ayah' => 10]),
    ]])->assertOk();

    expect(array_column($res->json('results'), 'status'))->toBe(['created', 'duplicate', 'error', 'error'])
        ->and($res->json('results.0.pages'))->toBe(['from' => 2, 'to' => 21, 'count' => 20])
        ->and(Recitation::count())->toBe(1);
});

it('lists the teacher recitations with updated_since', function () {
    recite($this->s['student']);
    recite(foreignStudent());
    $this->getJson('/api/v1/teacher/recitations')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/teacher/recitations?updated_since='.urlencode(now()->addMinute()->toIso8601String()))->assertJsonCount(0, 'data');
});

it('syncs attendance in a batch: upsert per day, absence returns a wa.me link, foreign students rejected', function () {
    $date = today('Asia/Gaza')->toDateString();
    $u1 = (string) Str::uuid();
    $res = $this->postJson('/api/v1/teacher/attendance/batch', ['items' => [
        ['client_uuid' => $u1, 'student_id' => $this->s['student']->id, 'date' => $date, 'status' => 'absent'],
        ['client_uuid' => (string) Str::uuid(), 'student_id' => $this->s['other']->id, 'date' => $date, 'status' => 'present'],
        ['client_uuid' => (string) Str::uuid(), 'student_id' => foreignStudent()->id, 'date' => $date, 'status' => 'present'],
    ]])->assertOk();

    expect(array_column($res->json('results'), 'status'))->toBe(['ok', 'ok', 'error'])
        ->and($res->json('results.0.whatsapp_url'))->toStartWith('https://wa.me/')
        ->and($res->json('results.1.whatsapp_url'))->toBeNull();

    // the same item again (offline retry) and a correction to "late" keep one row
    $this->postJson('/api/v1/teacher/attendance/batch', ['items' => [['client_uuid' => $u1, 'student_id' => $this->s['student']->id, 'date' => $date, 'status' => 'absent']]])->assertOk();
    $this->postJson('/api/v1/teacher/attendance/batch', ['items' => [['client_uuid' => (string) Str::uuid(), 'student_id' => $this->s['student']->id, 'date' => $date, 'status' => 'late']]])
        ->assertJsonPath('results.0.status', 'ok');
    expect(Attendance::where('student_id', $this->s['student']->id)->count())->toBe(1)
        ->and(Attendance::where('student_id', $this->s['student']->id)->first()->status->value)->toBe('late');
});

it('rejects an attendance uuid reused for another student and validates input', function () {
    $u = (string) Str::uuid();
    $date = today('Asia/Gaza')->toDateString();
    $this->postJson('/api/v1/teacher/attendance/batch', ['items' => [['client_uuid' => $u, 'student_id' => $this->s['student']->id, 'date' => $date, 'status' => 'present']]]);
    $this->postJson('/api/v1/teacher/attendance/batch', ['items' => [['client_uuid' => $u, 'student_id' => $this->s['other']->id, 'date' => $date, 'status' => 'present']]])
        ->assertJsonPath('results.0.status', 'error');
    $this->postJson('/api/v1/teacher/attendance/batch', ['items' => [['client_uuid' => $u, 'student_id' => 1, 'date' => '2099-01-01', 'status' => 'gone']]])
        ->assertStatus(422)->assertJsonValidationErrors(['items.0.date', 'items.0.status']);
});

it('serves the mushaf map (604 cells) and today\'s wird for the teacher\'s student', function () {
    recite($this->s['student'], ['grade' => 3, 'recited_on' => today('Asia/Gaza')->subDays(5)->toDateString()]);
    $this->getJson("/api/v1/students/{$this->s['student']->id}/mushaf-map")->assertOk()
        ->assertJsonCount(604, 'pages')->assertJsonCount(30, 'juz')
        ->assertJsonPath('totals.review_due', 20)
        ->assertJsonPath('compact', fn ($c) => strlen($c) === 604 && $c[1] === 'd');
    $this->getJson("/api/v1/students/{$this->s['student']->id}/review-today")->assertOk()
        ->assertJsonPath('limit', 5)->assertJsonCount(5, 'pages')->assertJsonPath('ranges.0.from', 2)->assertJsonPath('ranges.0.to', 6);
    $this->getJson("/api/v1/students/{$this->s['student']->id}")->assertOk()->assertJsonPath('data.plan.direction', 'from_nas');
    $this->getJson("/api/v1/students/{$this->s['student']->id}/recitations")->assertOk()->assertJsonCount(1, 'data');
    $this->getJson("/api/v1/students/{$this->s['student']->id}/attendance")->assertOk();
});

it('hides other circles\' students from the teacher (403)', function () {
    $f = foreignStudent();
    foreach (['', '/mushaf-map', '/review-today', '/recitations', '/attendance'] as $suffix) {
        $this->getJson("/api/v1/students/{$f->id}{$suffix}")->assertForbidden();
    }
});

it('blocks parents from teacher endpoints', function () {
    $this->actingAs($this->s['parent'])->getJson('/api/v1/teacher/circle')->assertForbidden();
    $this->actingAs($this->s['parent'])->postJson('/api/v1/teacher/recitations', recitationPayload($this->s['student']))->assertForbidden();
});

it('answers in English when the app asks for it', function () {
    recite($this->s['student']);
    $this->withHeader('Accept-Language', 'en')->getJson('/api/v1/teacher/recitations')
        ->assertJsonPath('data.0.range_label', 'Al-Baqara 1 – Al-Baqara 141')->assertJsonPath('data.0.type_label', 'New memorization');
});
