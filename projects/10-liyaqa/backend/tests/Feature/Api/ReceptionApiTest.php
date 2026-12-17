<?php

use App\Models\CheckIn;
use App\Models\Member;
use App\Models\Section;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

it('lists sections with local opening hours', function () {
    Section::factory()->hours(['sat' => [['06:00', '23:00']]])->create();
    Sanctum::actingAs(reception());
    $this->getJson('/api/v1/reception/sections')->assertOk()
        ->assertJsonPath('data.0.opening_hours.sat.0', ['06:00', '23:00'])->assertJsonPath('timezone', 'Asia/Gaza');
});

it('mirrors members for offline use with deltas, including subscription changes and deletions', function () {
    $m = Member::factory()->create();
    $sub = subscribe($m);
    $other = Member::factory()->create();
    Sanctum::actingAs(reception());
    $full = $this->getJson('/api/v1/reception/members')->assertOk();
    expect($full->json('data'))->toHaveCount(2)->and($full->json('data.0.qr_token'))->toBe($m->qr_token)
        ->and($full->json('data.0.subscriptions.0.end_date'))->toBe($sub->end_date);
    $since = $full->json('server_time');

    travelToLocal('2026-12-19 10:05');
    $sub->freezes()->create(['from_date' => d(1), 'to_date' => d(2), 'days' => 2, 'reason' => 'x']); // touches subscription → member
    $other->delete();
    $delta = $this->getJson('/api/v1/reception/members?updated_since='.urlencode($since))->assertOk()->json('data');
    expect(collect($delta)->pluck('id')->sort()->values()->all())->toBe([$m->id, $other->id])
        ->and(collect($delta)->firstWhere('id', $other->id)['deleted'])->toBeTrue()
        ->and(collect($delta)->firstWhere('id', $m->id)['subscriptions'][0]['freezes'])->toBe([[d(1), d(2)]]);
});

it('syncs a batch of offline scans per item and flags device mismatches', function () {
    $section = Section::factory()->create();
    $ok = Member::factory()->create(['section_id' => $section->id]);
    subscribe($ok);
    $expired = Member::factory()->create(['section_id' => $section->id]);
    subscribe($expired, null, -40, -2);
    Sanctum::actingAs(reception());
    $items = [
        ['client_uuid' => (string) Str::uuid(), 'qr_token' => $ok->qr_token, 'section_id' => $section->id, 'checked_at' => now()->subHour()->toIso8601String(), 'client_result' => 'allowed', 'device_id' => 'tab-1'],
        ['client_uuid' => (string) Str::uuid(), 'qr_token' => $expired->qr_token, 'section_id' => $section->id, 'checked_at' => now()->toIso8601String(), 'client_result' => 'allowed'],
        ['client_uuid' => (string) Str::uuid(), 'member_id' => $ok->id, 'section_id' => 999, 'checked_at' => now()->toIso8601String()],
        ['client_uuid' => (string) Str::uuid(), 'qr_token' => $ok->qr_token, 'section_id' => $section->id, 'checked_at' => now()->addDay()->toIso8601String()],
    ];
    $res = $this->postJson('/api/v1/reception/check-ins/batch', ['items' => $items])->assertOk()->json('data');
    expect($res[0])->toMatchArray(['status' => 'created', 'result' => 'allowed', 'counted' => true, 'mismatch' => false])
        ->and($res[1])->toMatchArray(['status' => 'created', 'result' => 'denied', 'reason' => 'expired', 'mismatch' => true])
        ->and($res[2]['status'])->toBe('error')->and($res[3]['status'])->toBe('error');
    expect(CheckIn::count())->toBe(2);
    $this->getJson('/api/v1/reception/today')->assertOk()->assertJsonPath('data.visits', 1)->assertJsonPath('data.denied', 1);
});

it('validates the batch and is closed to members and trainers', function () {
    Sanctum::actingAs(reception());
    $this->postJson('/api/v1/reception/check-ins/batch', ['items' => [['client_uuid' => 'bad']]])->assertStatus(422);
    Sanctum::actingAs(memberUser());
    $this->getJson('/api/v1/reception/members')->assertForbidden();
    Sanctum::actingAs(trainerUser());
    $this->postJson('/api/v1/reception/check-ins/batch', ['items' => []])->assertForbidden();
});

it('lets the admin use the scanner endpoints too', function () {
    Sanctum::actingAs(admin());
    $this->getJson('/api/v1/reception/sections')->assertOk();
});
