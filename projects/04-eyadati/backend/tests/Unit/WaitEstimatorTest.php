<?php

use App\Domain\Queue\WaitEstimator;

it('estimates wait = people before you × average visit', function () {
    expect(WaitEstimator::minutesFor(4, 12))->toBe(48)
        ->and(WaitEstimator::minutesFor(0, 12))->toBe(0)
        ->and(WaitEstimator::minutesFor(-1, 12))->toBe(0);
});

it('averages only the last 10 visits and falls back to the clinic default', function () {
    expect(WaitEstimator::average([], 12))->toBe(12)
        ->and(WaitEstimator::average([10, 20], 12))->toBe(15)
        ->and(WaitEstimator::average(array_merge(array_fill(0, 10, 10), [100, 100]), 12))->toBe(10);
});
