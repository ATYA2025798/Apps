<?php

namespace App\Support\Quran;

use App\Enums\PageStatus;
use InvalidArgumentException;

/**
 * The review engine's rule (spec §3):
 * due = last_recited + interval, interval by grade: 5 → 14 days, 4 → 7, 3 → 3, ≤ 2 → 1 and the page is marked weak.
 */
final class ReviewSchedule
{
    public const MIN_GRADE = 1;

    public const MAX_GRADE = 5;

    public static function intervalDays(int $grade): int
    {
        self::assertGrade($grade);

        return match (true) {
            $grade >= 5 => 14,
            $grade === 4 => 7,
            $grade === 3 => 3,
            default => 1,
        };
    }

    public static function statusFor(int $grade): PageStatus
    {
        self::assertGrade($grade);

        return $grade <= 2 ? PageStatus::Weak : PageStatus::Memorized;
    }

    private static function assertGrade(int $grade): void
    {
        if ($grade < self::MIN_GRADE || $grade > self::MAX_GRADE) {
            throw new InvalidArgumentException("Grade must be between 1 and 5, got {$grade}.");
        }
    }
}
