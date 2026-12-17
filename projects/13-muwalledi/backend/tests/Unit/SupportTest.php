<?php

use App\Enums\Currency;
use App\Models\Setting;
use App\Support\LocalTime;
use App\Support\Money;
use App\Support\Phone;

it('parses and converts money without floats', function () {
    expect(Money::parse('150'))->toBe(15000)->and(Money::parse('150.5'))->toBe(15050)->and(Money::parse('0.05'))->toBe(5)
        ->and(Money::convert(1000, Currency::USD, Currency::ILS, '3.65'))->toBe(3650)
        ->and(Money::convert(3650, Currency::ILS, Currency::USD, '3.65'))->toBe(1000)
        ->and(Money::convert(100, Currency::ILS, Currency::USD, '3'))->toBe(33)
        ->and(fn () => Money::parse('1,5'))->toThrow(InvalidArgumentException::class)
        ->and(Currency::ILS->format(-12345))->toBe('-123.45 ₪');
});

it('validates local and international phones and builds wa.me numbers', function () {
    expect(Phone::isLocal('0591234567'))->toBeTrue()->and(Phone::isLocal('059123'))->toBeFalse()
        ->and(Phone::isInternational('+972591234567'))->toBeTrue()
        ->and(Phone::forWhatsApp('0591234567'))->toBe('970591234567');
});

it('computes Gaza day bounds in UTC', function () {
    [$from, $to] = LocalTime::dayBounds('2026-12-10');
    expect($from->toIso8601String())->toBe('2026-12-09T22:00:00+00:00')->and($to->format('H:i:s'))->toBe('21:59:59');
});

it('reads settings with config defaults and caches writes', function () {
    expect(Setting::int('official_cap_per_kwh'))->toBe(2900)->and(Setting::currency())->toBe(Currency::ILS);
    Setting::set('official_cap_per_kwh', 3100);
    expect(Setting::int('official_cap_per_kwh'))->toBe(3100)->and(Setting::allWithDefaults())->toHaveKey('reconnect_fee');
});
