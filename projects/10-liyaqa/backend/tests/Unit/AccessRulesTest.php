<?php

use App\Domain\AccessRules;
use App\Domain\OpeningHours;
use App\Enums\DenyReason;
use Carbon\CarbonImmutable;

// Fixed "now": Saturday 2026-12-19 10:00 Gaza
$now = fn () => CarbonImmutable::parse('2026-12-19 10:00', 'Asia/Gaza');
$member = ['id' => 1, 'is_active' => true, 'section_id' => 1];
$men = ['id' => 1, 'kind' => 'men', 'hours' => OpeningHours::from(['sat' => [['06:00', '23:00']]])];
$sub = fn (array $o = []) => $o + ['id' => 7, 'status' => 'active', 'start_date' => '2026-12-01', 'end_date' => '2026-12-30', 'freezes' => []];

it('allows an active subscription in the right section during opening hours and counts days left', function () use ($now, $member, $men, $sub) {
    $d = AccessRules::evaluate($member, [$sub()], $men, $now());
    expect($d->allowed)->toBeTrue()->and($d->reason)->toBeNull()
        ->and($d->daysLeft)->toBe(12) // 19 → 30 inclusive
        ->and($d->subscriptionId)->toBe(7);
});

it('denies with the right reason', function (array $subs, DenyReason $reason, ?array $memberOverride = null, ?array $sectionOverride = null) use ($now, $member, $men) {
    $d = AccessRules::evaluate($memberOverride === [] ? null : ($memberOverride ?? $member), $subs, $sectionOverride ?? $men, $now());
    expect($d->allowed)->toBeFalse()->and($d->reason)->toBe($reason);
})->with([
    'unknown card' => [[], DenyReason::UnknownCard, []],
    'no subscription at all' => [[], DenyReason::NoSubscription],
    'expired by date' => [[['id' => 1, 'status' => 'active', 'start_date' => '2026-11-01', 'end_date' => '2026-12-18']], DenyReason::Expired],
    'expired status (last day passed)' => [[['id' => 1, 'status' => 'expired', 'start_date' => '2026-11-01', 'end_date' => '2026-11-30']], DenyReason::Expired],
    'not started yet' => [[['id' => 1, 'status' => 'active', 'start_date' => '2026-12-20', 'end_date' => '2027-01-18']], DenyReason::NotStarted],
    'frozen by an interval' => [[['id' => 1, 'status' => 'active', 'start_date' => '2026-12-01', 'end_date' => '2027-01-05', 'freezes' => [['2026-12-18', '2026-12-22']]]], DenyReason::Frozen],
    'frozen status' => [[['id' => 1, 'status' => 'frozen', 'start_date' => '2026-12-01', 'end_date' => '2027-01-05']], DenyReason::Frozen],
    'cancelled' => [[['id' => 1, 'status' => 'cancelled', 'start_date' => '2026-12-01', 'end_date' => '2026-12-30']], DenyReason::Cancelled],
    'inactive member' => [[['id' => 1, 'status' => 'active', 'start_date' => '2026-12-01', 'end_date' => '2026-12-30']], DenyReason::InactiveMember, ['id' => 1, 'is_active' => false, 'section_id' => 1]],
    'wrong section' => [[['id' => 1, 'status' => 'active', 'start_date' => '2026-12-01', 'end_date' => '2026-12-30']], DenyReason::WrongSection, null,
        ['id' => 2, 'kind' => 'women', 'hours' => OpeningHours::from(['sat' => [['06:00', '23:00']]])]],
    'outside hours' => [[['id' => 1, 'status' => 'active', 'start_date' => '2026-12-01', 'end_date' => '2026-12-30']], DenyReason::OutsideHours, null,
        ['id' => 1, 'kind' => 'men', 'hours' => OpeningHours::from(['sat' => [['16:00', '23:00']]])]],
]);

it('lets anyone into a mixed section', function () use ($now, $member, $sub) {
    $mixed = ['id' => 3, 'kind' => 'mixed', 'hours' => OpeningHours::from(['sat' => [['06:00', '23:00']]])];
    expect(AccessRules::evaluate($member, [$sub()], $mixed, $now())->allowed)->toBeTrue();
});

it('uses a renewal that starts today even if an older subscription ended yesterday', function () use ($now, $member, $men) {
    $subs = [
        ['id' => 1, 'status' => 'expired', 'start_date' => '2026-11-19', 'end_date' => '2026-12-18'],
        ['id' => 2, 'status' => 'active', 'start_date' => '2026-12-19', 'end_date' => '2027-01-17'],
    ];
    $d = AccessRules::evaluate($member, $subs, $men, $now());
    expect($d->allowed)->toBeTrue()->and($d->subscriptionId)->toBe(2)->and($d->daysLeft)->toBe(30);
});

it('is allowed on the last day with 1 day left and checks subscription before hours', function () use ($now, $member, $sub) {
    $closed = ['id' => 1, 'kind' => 'men', 'hours' => OpeningHours::from([])];
    expect(AccessRules::evaluate($member, [$sub(['end_date' => '2026-12-19'])], ['id' => 1, 'kind' => 'men', 'hours' => OpeningHours::from(['sat' => [['06:00', '23:00']]])], $now())->daysLeft)->toBe(1)
        ->and(AccessRules::evaluate($member, [$sub(['end_date' => '2026-12-10'])], $closed, $now())->reason)->toBe(DenyReason::Expired);
});
