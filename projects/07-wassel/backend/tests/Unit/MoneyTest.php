<?php

use App\Support\Money;

it('formats agorot as shekels', function () {
    expect(Money::format(123456))->toBe('1,234.56 ₪')
        ->and(Money::format(-500))->toBe('-5.00 ₪')
        ->and(Money::format(0, false))->toBe('0.00')
        ->and(Money::format(null))->toBe('—');
});

it('converts shekels to agorot without float drift', function () {
    expect(Money::toMinor('45.5'))->toBe(4550)->and(Money::toMinor(0.1 + 0.2))->toBe(30)->and(Money::toMinor(null))->toBe(0)
        ->and(Money::toMajor(1999))->toBe(19.99)->and(Money::toMajor(null))->toBeNull();
});

it('rounds percentages half-up to the agora', function (int $amount, int $percent, int $expected) {
    expect(Money::percent($amount, $percent))->toBe($expected);
})->with([[1000, 40, 400], [1000, 35, 350], [1250, 50, 625], [999, 50, 500], [1001, 33, 330], [0, 50, 0], [1000, 0, 0], [1000, 100, 1000]]);
