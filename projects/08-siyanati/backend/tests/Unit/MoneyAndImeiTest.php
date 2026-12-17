<?php

use App\Actions\Tickets\FindActiveWarranty;
use App\Enums\CheckResult;
use App\Models\Quote;
use App\Support\Money;
use App\Support\Phone;

it('formats agorot as shekels', function () {
    expect(Money::format(12000))->toBe('120 ₪')
        ->and(Money::format(12050))->toBe('120.50 ₪')
        ->and(Money::format(null))->toBe('—')
        ->and(Money::toMinor('12.5'))->toBe(1250)
        ->and(Money::toMinor(null))->toBe(0);
});

it('normalises IMEIs to digits', function () {
    expect(FindActiveWarranty::normalize('35-678901 234567/8'))->toBe('356789012345678')
        ->and(FindActiveWarranty::normalize('  '))->toBeNull()
        ->and(FindActiveWarranty::normalize(null))->toBeNull();
});

it('sums quote lines with quantities and ignores negative prices', function () {
    expect(Quote::totalOf([
        ['description' => 'a', 'qty' => 2, 'unit_price' => 1500],
        ['description' => 'b', 'qty' => 0, 'unit_price' => 1000],
        ['description' => 'c', 'qty' => 1, 'unit_price' => -50],
    ]))->toBe(4000);
});

it('starts every inspection item as not checked', function () {
    expect(CheckResult::blankInspection())->toHaveCount(8)->each->toBe('not_checked');
});

it('builds wa.me numbers from local and international phones', function () {
    expect(Phone::forWhatsApp('0599123456'))->toBe('970599123456')
        ->and(Phone::forWhatsApp('+972599123456'))->toBe('972599123456');
});
