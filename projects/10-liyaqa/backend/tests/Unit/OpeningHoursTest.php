<?php

use App\Domain\OpeningHours;
use Carbon\CarbonImmutable;

$at = fn (string $local) => CarbonImmutable::parse($local, 'Asia/Gaza');

it('is open inside an interval and closed at its end (end exclusive)', function () use ($at) {
    $h = OpeningHours::from(['sat' => [['06:00', '14:00'], ['16:00', '23:00']]]);
    // 2026-12-19 is a Saturday
    expect($h->isOpenAt($at('2026-12-19 06:00')))->toBeTrue()
        ->and($h->isOpenAt($at('2026-12-19 13:59')))->toBeTrue()
        ->and($h->isOpenAt($at('2026-12-19 14:00')))->toBeFalse()
        ->and($h->isOpenAt($at('2026-12-19 15:30')))->toBeFalse()
        ->and($h->isOpenAt($at('2026-12-19 22:59')))->toBeTrue()
        ->and($h->isOpenAt($at('2026-12-19 05:59')))->toBeFalse();
});

it('treats a missing or empty day as closed', function () use ($at) {
    $h = OpeningHours::from(['sat' => [['06:00', '23:00']], 'fri' => []]);
    expect($h->isOpenAt($at('2026-12-18 12:00')))->toBeFalse() // Friday
        ->and($h->isOpenAt($at('2026-12-20 12:00')))->toBeFalse(); // Sunday, missing
});

it('evaluates in Gaza local time, not UTC', function () {
    $h = OpeningHours::from(['sat' => [['00:00', '01:00']]]);
    // 23:30 UTC on Friday = 01:30 Saturday in Gaza (UTC+2) → closed; 22:30 UTC Friday = 00:30 Saturday → open
    expect($h->isOpenAt(CarbonImmutable::parse('2026-12-18 22:30', 'UTC')))->toBeTrue()
        ->and($h->isOpenAt(CarbonImmutable::parse('2026-12-18 23:30', 'UTC')))->toBeFalse();
});

it('supports 24:00 as an end and rejects malformed intervals', function () use ($at) {
    expect(OpeningHours::from(['sat' => [['00:00', '24:00']]])->isOpenAt($at('2026-12-19 23:59')))->toBeTrue()
        ->and(OpeningHours::isValid(['sat' => [['14:00', '06:00']]]))->toBeFalse()
        ->and(OpeningHours::isValid(['sat' => [['6:00', '12:00']]]))->toBeFalse()
        ->and(OpeningHours::isValid(['sat' => [['06:00']]]))->toBeFalse()
        ->and(OpeningHours::isValid(null))->toBeTrue();
});
