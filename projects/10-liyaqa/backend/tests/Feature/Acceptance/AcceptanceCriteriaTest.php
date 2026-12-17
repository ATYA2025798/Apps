<?php

/*
 * docs/specs/10-liyaqa.md §8 — one test (or more) per acceptance criterion.
 * Offline scanning itself (no internet) is covered by the Flutter tests (test/features/access_rules_test.dart,
 * test/core/sync_service_test.dart): the app decides locally with the same rule; these tests cover the server side.
 */

use App\Actions\Bookings\BookSession;
use App\Actions\Bookings\CancelBooking;
use App\Actions\Subscriptions\FreezeSubscription;
use App\Domain\AccessRules;
use App\Domain\OpeningHours;
use App\Enums\DenyReason;
use App\Exceptions\BusinessRuleException;
use App\Filament\Widgets\ExpiringSoon;
use App\Models\Booking;
use App\Models\CheckIn;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Section;
use App\Support\Clock;
use App\Support\Reminder;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;

it('AC1: scanning an expired, frozen or out-of-hours card is denied with the right reason (server and offline rule agree)', function () {
    $section = Section::factory()->hours(['sat' => [['06:00', '09:00']], 'sun' => [['06:00', '23:00']]])->create();
    $expired = Member::factory()->create(['section_id' => $section->id]);
    subscribe($expired, null, -40, -1);
    $frozen = Member::factory()->create(['section_id' => $section->id]);
    subscribe($frozen)->freezes()->create(['from_date' => d(0), 'to_date' => d(2), 'days' => 3, 'reason' => 'سفر']);
    $valid = Member::factory()->create(['section_id' => $section->id]);
    subscribe($valid);

    Sanctum::actingAs(reception());
    // The offline device decides with the downloaded mirror; we replay its decision through the same rule.
    $mirror = collect($this->getJson('/api/v1/reception/members')->json('data'))->keyBy('qr_token');
    $hours = OpeningHours::from($this->getJson('/api/v1/reception/sections')->json('data.0.opening_hours'));
    $offline = fn (Member $m) => AccessRules::evaluate(
        ['id' => $m->id, 'is_active' => $mirror[$m->qr_token]['is_active'], 'section_id' => $mirror[$m->qr_token]['section_id']],
        $mirror[$m->qr_token]['subscriptions'], ['id' => $section->id, 'kind' => 'men', 'hours' => $hours], now());

    $items = collect([$expired, $frozen, $valid])->map(fn (Member $m) => [
        'client_uuid' => (string) Str::uuid(), 'qr_token' => $m->qr_token, 'section_id' => $section->id,
        'checked_at' => now()->toIso8601String(), 'client_result' => $offline($m)->allowed ? 'allowed' : 'denied',
    ])->all();
    $res = $this->postJson('/api/v1/reception/check-ins/batch', ['items' => $items])->json('data');

    expect($offline($expired)->reason)->toBe(DenyReason::Expired)->and($res[0]['reason'])->toBe('expired')
        ->and($offline($frozen)->reason)->toBe(DenyReason::Frozen)->and($res[1]['reason'])->toBe('frozen')
        ->and($offline($valid)->reason)->toBe(DenyReason::OutsideHours)->and($res[2]['reason'])->toBe('outside_hours') // Saturday 10:00, closes 09:00
        ->and(collect($res)->pluck('mismatch')->unique()->all())->toBe([false]);
});

it('AC2: syncing 200 check-ins is idempotent', function () {
    $section = Section::factory()->create();
    $members = Member::factory()->count(20)->create(['section_id' => $section->id]);
    $members->each(fn ($m) => subscribe($m));
    $items = [];
    for ($i = 0; $i < 200; $i++) {
        $items[] = ['client_uuid' => (string) Str::uuid(), 'qr_token' => $members[$i % 20]->qr_token, 'section_id' => $section->id,
            'checked_at' => now()->subMinutes(200 - $i)->toIso8601String(), 'device_id' => 'tab-1'];
    }
    Sanctum::actingAs(reception());
    $first = $this->postJson('/api/v1/reception/check-ins/batch', ['items' => $items])->assertOk()->json('data');
    $again = $this->postJson('/api/v1/reception/check-ins/batch', ['items' => $items])->assertOk()->json('data');
    expect(collect($first)->countBy('status')->all())->toBe(['created' => 200])
        ->and(collect($again)->countBy('status')->all())->toBe(['duplicate' => 200])
        ->and(collect($again)->pluck('id')->all())->toBe(collect($first)->pluck('id')->all())
        ->and(CheckIn::count())->toBe(200)
        ->and(CheckIn::where('counted', true)->count())->toBe(20); // one visit per member per day
});

it('AC3: freezing extends the end date and never exceeds the plan limit', function () {
    $s = subscribe(Member::factory()->create(), Plan::factory()->create(['max_freeze_days' => 7]), -5, 24);
    $end = $s->end_date;
    app(FreezeSubscription::class)->handle($s, d(1), d(4), 'سفر');
    expect($s->refresh()->end_date)->toBe(Clock::addDays($end, 4));
    expect(fn () => app(FreezeSubscription::class)->handle($s->refresh(), d(10), d(13), 'مرض'))->toThrow(BusinessRuleException::class);
    expect($s->refresh()->frozen_days_used)->toBe(4)->and($s->end_date)->toBe(Clock::addDays($end, 4));
});

it('AC4: booking respects capacity and class credits; early cancellation refunds the credit', function () {
    $section = Section::factory()->create();
    $plan = Plan::factory()->limited(1)->create();
    $a = Member::factory()->create(['section_id' => $section->id]);
    $b = Member::factory()->create(['section_id' => $section->id]);
    subscribe($a, $plan);
    subscribe($b, $plan);
    $s1 = sessionIn($section, '2026-12-21 18:00', capacity: 1);
    $s2 = sessionIn($section, '2026-12-22 18:00', capacity: 5);
    $book = fn ($m, $s) => app(BookSession::class)->handle($m, $s, (string) Str::uuid())[0];

    $ba = $book($a, $s1);
    expect(fn () => $book($b, $s1))->toThrow(BusinessRuleException::class, __('liyaqa.errors.session_full'));
    expect(fn () => $book($a, $s2))->toThrow(BusinessRuleException::class); // 1 credit used
    app(CancelBooking::class)->handle($ba); // > 2h before → refund
    expect($ba->refresh()->credit_refunded)->toBeTrue()->and($book($a, $s2))->toBeInstanceOf(Booking::class);
});

it('AC5: the "ending within 7 days" list is correct and its WhatsApp link carries a ready Arabic message', function () {
    $in3 = Member::factory()->create(['name' => 'سامي الحلبي', 'phone' => '0599123456']);
    $s3 = subscribe($in3, Plan::factory()->create(['name' => 'شهري']), -26, 3);
    $in8 = Member::factory()->create();
    subscribe($in8, null, -20, 8);
    $renewed = Member::factory()->create();
    subscribe($renewed, null, -25, 2);
    subscribe($renewed, null, 3, 32);
    $frozen = Member::factory()->create();
    subscribe($frozen, null, -25, 2, ['status' => 'frozen']);
    $expired = Member::factory()->create();
    subscribe($expired, null, -30, -1);

    $this->actingAs(reception());
    Livewire::test(ExpiringSoon::class)->assertCanSeeTableRecords([$s3])->assertCountTableRecords(1);

    $url = Reminder::url($s3);
    expect($url)->toStartWith('https://wa.me/970599123456?text=');
    $text = rawurldecode(substr($url, strpos($url, '=') + 1));
    expect($text)->toContain('سامي')->toContain('شهري')->toContain($s3->end_date)->toContain('متبقٍ 4 يوم');
});

it('AC6: a member cannot see another member\'s data and a trainer sees only his trainees', function () {
    $a = memberUser();
    $b = memberUser();
    $subB = subscribe($b->member);
    $s = sessionIn($b->member->section);
    $bookingB = Booking::create(['class_session_id' => $s->id, 'member_id' => $b->member->id, 'subscription_id' => $subB->id, 'client_uuid' => (string) Str::uuid()]);

    Sanctum::actingAs($a);
    $this->getJson('/api/v1/me/membership')->assertOk()->assertJsonPath('data.card.id', $a->member->id)->assertDontSee($b->member->qr_token);
    $this->deleteJson("/api/v1/bookings/{$bookingB->id}")->assertNotFound();
    $this->getJson('/api/v1/reception/members')->assertForbidden();
    $this->getJson("/api/v1/trainer/members/{$b->member->id}")->assertForbidden();

    $t = trainerUser();
    $t->trainer->members()->attach($a->member);
    Sanctum::actingAs($t);
    $this->getJson('/api/v1/trainer/members')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $a->member->id);
    $this->getJson("/api/v1/trainer/members/{$b->member->id}")->assertNotFound();
});
