<?php

use App\Enums\PageStatus;
use App\Support\Quran\ReviewSchedule;

it('maps each grade to the spec interval', function (int $grade, int $days, PageStatus $status) {
    expect(ReviewSchedule::intervalDays($grade))->toBe($days)
        ->and(ReviewSchedule::statusFor($grade))->toBe($status);
})->with([
    'grade 5 → 14 days' => [5, 14, PageStatus::Memorized],
    'grade 4 → 7 days' => [4, 7, PageStatus::Memorized],
    'grade 3 → 3 days' => [3, 3, PageStatus::Memorized],
    'grade 2 → 1 day, weak' => [2, 1, PageStatus::Weak],
    'grade 1 → 1 day, weak' => [1, 1, PageStatus::Weak],
]);

it('rejects grades outside 1..5', function (int $g) {
    ReviewSchedule::intervalDays($g);
})->with([0, 6, -1])->throws(InvalidArgumentException::class);
