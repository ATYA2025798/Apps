<?php

use App\Actions\Subscriptions\CancelSubscription;
use App\Actions\Subscriptions\FreezeSubscription;
use App\Actions\Subscriptions\RefreshStatuses;
use App\Actions\Subscriptions\SubscribeMember;
use App\Enums\BookingStatus;
use App\Enums\SubscriptionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Booking;
use App\Models\Member;
use App\Models\Plan;
use Illuminate\Support\Str;

$freeze = fn ($sub, string $from, string $to) => app(FreezeSubscription::class)->handle($sub, $from, $to, 'سفر');

describe('renewal', function () {
    it('starts today when there is no running subscription', function () {
        $m = Member::factory()->create();
        subscribe($m, null, -40, -1, ['status' => SubscriptionStatus::Expired]);
        $s = renew($m, Plan::factory()->create(['duration_days' => 30]));
        expect($s->start_date)->toBe('2026-12-19')->and($s->end_date)->toBe('2027-01-17')->and($s->status)->toBe(SubscriptionStatus::Active);
    });

    it('starts the day after the running subscription ends', function () {
        $m = Member::factory()->create();
        subscribe($m, null, -20, 9); // ends 2026-12-28
        $s = renew($m, Plan::factory()->create(['duration_days' => 90]));
        expect($s->start_date)->toBe('2026-12-29')->and($s->end_date)->toBe('2027-03-28');
    });

    it('chains after an already queued renewal and ignores cancelled ones', function () {
        $m = Member::factory()->create();
        subscribe($m, null, -20, 9);
        subscribe($m, null, 10, 39); // queued renewal ends 2027-01-27
        subscribe($m, null, 40, 69, ['status' => SubscriptionStatus::Cancelled]);
        expect(renew($m, Plan::factory()->create())->start_date)->toBe('2027-01-28');
    });

    it('snapshots price, applies discount and refuses inactive plans or members', function () {
        $m = Member::factory()->create();
        $plan = Plan::factory()->create(['price_minor' => 20000]);
        $s = app(SubscribeMember::class)->handle($m, $plan, null, 2000);
        expect($s->price_minor)->toBe(20000)->and($s->dueMinor())->toBe(18000);
        expect(fn () => renew($m, Plan::factory()->create(['is_active' => false])))->toThrow(BusinessRuleException::class);
        $m->update(['is_active' => false]);
        expect(fn () => renew($m, $plan))->toThrow(BusinessRuleException::class);
    });
});

describe('freeze', function () use ($freeze) {
    it('adds the frozen days to end_date and marks it frozen when it starts today', function () use ($freeze) {
        $s = subscribe(Member::factory()->create(), Plan::factory()->create(['max_freeze_days' => 10]), -5, 24); // ends 2027-01-12
        $freeze($s, '2026-12-19', '2026-12-23'); // 5 days
        $s->refresh();
        expect($s->end_date)->toBe('2027-01-17')->and($s->frozen_days_used)->toBe(5)->and($s->status)->toBe(SubscriptionStatus::Frozen);
    });

    it('never exceeds the plan limit across several freezes', function () use ($freeze) {
        $s = subscribe(Member::factory()->create(), Plan::factory()->create(['max_freeze_days' => 7]), -5, 24);
        $freeze($s, '2026-12-20', '2026-12-24'); // 5
        expect(fn () => $freeze($s->refresh(), '2026-12-28', '2026-12-30'))->toThrow(BusinessRuleException::class); // 3 > 2 left
        $freeze($s->refresh(), '2026-12-28', '2026-12-29'); // exactly 2 → 7
        expect($s->refresh()->frozen_days_used)->toBe(7)->and($s->freezeDaysAvailable())->toBe(0);
    });

    it('refuses expired, cancelled, past, overlapping or out-of-period freezes', function () use ($freeze) {
        $plan = Plan::factory()->create(['max_freeze_days' => 30]);
        $expired = subscribe(Member::factory()->create(), $plan, -40, -1, ['status' => SubscriptionStatus::Expired]);
        expect(fn () => $freeze($expired, '2026-12-19', '2026-12-20'))->toThrow(BusinessRuleException::class);
        $cancelled = subscribe(Member::factory()->create(), $plan, -5, 24, ['status' => SubscriptionStatus::Cancelled]);
        expect(fn () => $freeze($cancelled, '2026-12-19', '2026-12-20'))->toThrow(BusinessRuleException::class);

        $s = subscribe(Member::factory()->create(), $plan, -5, 24);
        expect(fn () => $freeze($s, '2026-12-18', '2026-12-20'))->toThrow(BusinessRuleException::class) // past
            ->and(fn () => $freeze($s, '2026-12-25', '2026-12-22'))->toThrow(BusinessRuleException::class) // reversed
            ->and(fn () => $freeze($s, '2027-02-01', '2027-02-03'))->toThrow(BusinessRuleException::class); // after end
        $freeze($s, '2026-12-22', '2026-12-25');
        expect(fn () => $freeze($s->refresh(), '2026-12-24', '2026-12-26'))->toThrow(BusinessRuleException::class); // overlap
    });

    it('shifts a queued renewal by the frozen days', function () use ($freeze) {
        $m = Member::factory()->create();
        $s = subscribe($m, Plan::factory()->create(['max_freeze_days' => 10]), -5, 9);
        $next = subscribe($m, null, 10, 39);
        $freeze($s, '2026-12-21', '2026-12-24'); // 4 days
        expect($next->refresh()->start_date)->toBe('2027-01-02')->and($next->end_date)->toBe('2027-01-31');
    });
});

it('refreshes statuses daily: expire, freeze and unfreeze', function () {
    $plan = Plan::factory()->create(['max_freeze_days' => 30]);
    $ended = subscribe(Member::factory()->create(), $plan, -30, -1);
    $toFreeze = subscribe(Member::factory()->create(), $plan, -5, 24);
    $toFreeze->freezes()->create(['from_date' => d(0), 'to_date' => d(2), 'days' => 3, 'reason' => 'x']);
    $toUnfreeze = subscribe(Member::factory()->create(), $plan, -10, 24, ['status' => SubscriptionStatus::Frozen]);
    $toUnfreeze->freezes()->create(['from_date' => d(-4), 'to_date' => d(-1), 'days' => 4, 'reason' => 'x']);

    expect(app(RefreshStatuses::class)->handle())->toBe(['expired' => 1, 'frozen' => 1, 'unfrozen' => 1])
        ->and($ended->refresh()->status)->toBe(SubscriptionStatus::Expired)
        ->and($toFreeze->refresh()->status)->toBe(SubscriptionStatus::Frozen)
        ->and($toUnfreeze->refresh()->status)->toBe(SubscriptionStatus::Active);
});

it('cancels a subscription and refunds its future bookings', function () {
    $user = memberUser();
    $s = subscribe($user->member, Plan::factory()->limited(4)->create());
    $session = sessionIn($user->member->section);
    $b = Booking::create(['class_session_id' => $session->id, 'member_id' => $user->member->id, 'subscription_id' => $s->id, 'client_uuid' => (string) Str::uuid()]);
    app(CancelSubscription::class)->handle($s, 'طلب العضو');
    expect($s->refresh()->status)->toBe(SubscriptionStatus::Cancelled)->and($b->refresh()->status)->toBe(BookingStatus::Cancelled)
        ->and($b->credit_refunded)->toBeTrue();
    expect(fn () => app(CancelSubscription::class)->handle($s))->toThrow(BusinessRuleException::class);
});
