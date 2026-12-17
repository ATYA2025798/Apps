<?php

namespace App\Domain\Payments;

use Carbon\CarbonImmutable;

/**
 * Splits a price (minor units) into N installments: equal parts rounded down to whole units (100 minor),
 * the remainder goes on the first installment. Due dates are monthly from the first due date
 * (clamped to month end, e.g. Jan 31 → Feb 28).
 */
final class InstallmentSplitter
{
    /** @return list<array{sequence:int, amount_minor:int, due_date:string}> */
    public static function split(int $totalMinor, int $count, string $firstDue): array
    {
        if ($count < 1) {
            throw new \InvalidArgumentException('Installment count must be at least 1.');
        }
        if ($totalMinor < 0) {
            throw new \InvalidArgumentException('Total cannot be negative.');
        }
        $part = intdiv(intdiv($totalMinor, $count), 100) * 100;
        $remainder = $totalMinor - $part * $count;
        $first = CarbonImmutable::parse($firstDue);
        $out = [];
        for ($i = 0; $i < $count; $i++) {
            $out[] = [
                'sequence' => $i + 1,
                'amount_minor' => $part + ($i === 0 ? $remainder : 0),
                'due_date' => $first->addMonthsNoOverflow($i)->toDateString(),
            ];
        }

        return $out;
    }
}
