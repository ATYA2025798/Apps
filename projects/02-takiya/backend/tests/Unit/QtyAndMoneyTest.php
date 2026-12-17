<?php

use App\Enums\Currency;
use App\Support\BatchStats;
use App\Support\Money;
use App\Support\Qty;

it('handles stock quantities as exact thousandths', function () {
    expect(Qty::toMilli('12.5'))->toBe(12500)
        ->and(Qty::toMilli(0.1) + Qty::toMilli(0.2))->toBe(300)
        ->and(Qty::fromMilli(1234567))->toBe('1234.567')
        ->and(Qty::display('3.000'))->toBe('3')
        ->and(Qty::display('2.500'))->toBe('2.5')
        ->and(Qty::fromMilli(-500))->toBe('-0.500');
});

it('computes cost per portion with half-up integer rounding', function () {
    expect(BatchStats::costPerPortion(100000, 300))->toBe(333)
        ->and(BatchStats::costPerPortion(1000, 3))->toBe(333)
        ->and(BatchStats::costPerPortion(1000, 6))->toBe(167)
        ->and(BatchStats::costPerPortion(500, 0))->toBeNull();
});

it('converts donations to ILS minor units without floats', function () {
    expect(Money::toIlsMinor(10000, Currency::USD, '3.7'))->toBe(37000)
        ->and(Money::toIlsMinor(100000, Currency::JOD, '5.2'))->toBe(52000)
        ->and(Money::parse('12.5', Currency::ILS))->toBe(1250);
});
