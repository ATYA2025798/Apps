<?php

use App\Actions\CheckIns\RecordCheckIn;
use App\Enums\CheckInResult;
use App\Enums\DenyReason;
use App\Models\CheckIn;
use App\Models\Member;
use App\Models\Section;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

$scan = fn (Member $m, ?Section $s = null, ?string $local = null, ?string $uuid = null) => app(RecordCheckIn::class)
    ->handle($s ?? $m->section, travelToLocalNoMove($local), $m->qr_token, null, null, $uuid);

function travelToLocalNoMove(?string $local): CarbonImmutable
{
    return $local ? CarbonImmutable::parse($local, 'Asia/Gaza')->utc() : CarbonImmutable::now();
}

it('logs every attempt and counts only the first allowed entry of the day', function () use ($scan) {
    $m = Member::factory()->create();
    subscribe($m);
    [$a] = $scan($m, null, '2026-12-19 07:00');
    [$b] = $scan($m, null, '2026-12-19 18:00');
    [$c] = $scan($m, null, '2026-12-20 07:00');
    expect($a->result)->toBe(CheckInResult::Allowed)->and($a->counted)->toBeTrue()
        ->and($b->result)->toBe(CheckInResult::Allowed)->and($b->counted)->toBeFalse()
        ->and($c->counted)->toBeTrue()
        ->and(CheckIn::count())->toBe(3);
});

it('counts the day in Gaza time (00:30 local belongs to the new day)', function () use ($scan) {
    $m = Member::factory()->create();
    subscribe($m);
    $scan($m, null, '2026-12-19 23:50');
    [$next] = $scan($m, null, '2026-12-20 00:30');
    expect($next->counted)->toBeTrue();
});

it('denies and logs expired, frozen, wrong section and outside hours with their reason', function () use ($scan) {
    $men = Section::factory()->hours(['sat' => [['06:00', '12:00']]])->create();
    $women = Section::factory()->women()->create();
    $expired = Member::factory()->create(['section_id' => $men->id]);
    subscribe($expired, null, -40, -1);
    $frozen = Member::factory()->create(['section_id' => $men->id]);
    subscribe($frozen)->freezes()->create(['from_date' => d(-1), 'to_date' => d(3), 'days' => 5, 'reason' => 'سفر']);
    $ok = Member::factory()->create(['section_id' => $men->id]);
    subscribe($ok);

    expect($scan($expired)[0]->reason)->toBe(DenyReason::Expired)
        ->and($scan($frozen)[0]->reason)->toBe(DenyReason::Frozen)
        ->and($scan($ok, $women)[0]->reason)->toBe(DenyReason::WrongSection)
        ->and($scan($ok, null, '2026-12-19 13:00')[0]->reason)->toBe(DenyReason::OutsideHours)
        ->and(CheckIn::where('result', 'denied')->where('counted', false)->count())->toBe(4);
});

it('logs unknown cards without a member', function () {
    [$c] = app(RecordCheckIn::class)->handle(Section::factory()->create(), now(), 'LYQ-not-a-real-token');
    expect($c->member_id)->toBeNull()->and($c->reason)->toBe(DenyReason::UnknownCard)->and($c->scanned_token)->toBe('LYQ-not-a-real-token');
});

it('is idempotent by client_uuid', function () use ($scan) {
    $m = Member::factory()->create();
    subscribe($m);
    $uuid = (string) Str::uuid();
    [$a, $created1] = $scan($m, null, null, $uuid);
    [$b, $created2] = $scan($m, null, null, $uuid);
    expect($created1)->toBeTrue()->and($created2)->toBeFalse()->and($a->id)->toBe($b->id)->and(CheckIn::count())->toBe(1);
});

it('a reissued QR invalidates the old card', function () {
    $m = Member::factory()->create();
    subscribe($m);
    $old = $m->qr_token;
    $m->update(['qr_token' => Member::newQrToken()]);
    [$c] = app(RecordCheckIn::class)->handle($m->section, now(), $old);
    expect($c->reason)->toBe(DenyReason::UnknownCard);
});
