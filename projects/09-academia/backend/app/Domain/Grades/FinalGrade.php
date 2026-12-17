<?php

namespace App\Domain\Grades;

/**
 * Weighted final grade in percent.
 * Each assessment contributes (score / max) × weight; the sum is divided by the total weight.
 * A missing score counts as 0 (the student missed the assessment). No assessments → null (no grade requirement).
 */
final class FinalGrade
{
    /**
     * @param  list<array{weight:int, max:int, score:float|int|null}>  $items
     */
    public static function percent(array $items): ?float
    {
        $totalWeight = 0;
        $earned = 0.0;
        foreach ($items as $item) {
            $weight = max(0, (int) $item['weight']);
            $max = max(1, (int) $item['max']);
            $score = $item['score'] === null ? 0.0 : max(0.0, min((float) $item['score'], $max));
            $totalWeight += $weight;
            $earned += $score / $max * $weight;
        }
        if ($totalWeight === 0) {
            return null;
        }

        return round($earned / $totalWeight * 100, 2);
    }
}
