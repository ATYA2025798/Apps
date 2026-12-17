<?php

use App\Enums\Currency;
use App\Support\Clock;
use App\Support\Money;

it('converts to ILS agorot with integer half-up math and back', function () {
    expect(Money::toIlsMinor(10000, Currency::USD, '3.7'))->toBe(37000)          // $100 → ₪370
        ->and(Money::toIlsMinor(1500, Currency::JOD, '5.2'))->toBe(780)            // 1.500 JOD → ₪7.80
        ->and(Money::fromIlsMinor(37000, Currency::USD, '3.7'))->toBe(10000)
        ->and(Money::parse('150.5', Currency::ILS))->toBe(15050)
        ->and(Money::parse('2.25', Currency::JOD))->toBe(2250);
});

it('does calendar arithmetic on Y-m-d strings', function () {
    expect(Clock::addDays('2026-12-30', 3))->toBe('2027-01-02')
        ->and(Clock::daysBetween('2026-12-19', '2026-12-30'))->toBe(11)
        ->and(Clock::today())->toBe('2026-12-19');
});
