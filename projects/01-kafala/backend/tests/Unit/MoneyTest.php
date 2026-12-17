<?php

use App\Enums\Currency;
use App\Support\Money;

it('converts USD cents to agorot with the decimal rate (integer math, half-up)', function () {
    expect(Money::toIlsMinor(5000, Currency::USD, '3.700000'))->toBe(18500)
        ->and(Money::toIlsMinor(5000, Currency::USD, '3.666666'))->toBe(18333)
        ->and(Money::toIlsMinor(1, Currency::USD, '3.65'))->toBe(4); // 3.65 agorot → 4
});

it('converts JOD fils (1/1000) correctly', function () {
    // 35.000 JOD × 5.15 = 180.25 ILS
    expect(Money::toIlsMinor(35_000, Currency::JOD, '5.150000'))->toBe(18025);
});

it('keeps ILS unchanged with rate 1', function () {
    expect(Money::toIlsMinor(18000, Currency::ILS, '1.000000'))->toBe(18000);
});

it('parses major amounts into minor units per currency', function () {
    expect(Money::parse('50', Currency::USD))->toBe(5000)
        ->and(Money::parse('50.5', Currency::USD))->toBe(5050)
        ->and(Money::parse('35.25', Currency::JOD))->toBe(35250)
        ->and(Money::parse(12.34, Currency::ILS))->toBe(1234);
});

it('rejects malformed rates', function () {
    Money::decimalToMicro('3,7');
})->throws(InvalidArgumentException::class);

it('formats amounts with the currency code', function () {
    expect(Currency::USD->format(5050))->toBe('50.50 USD')
        ->and(Currency::JOD->format(35250))->toBe('35.250 JOD');
});
