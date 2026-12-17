<?php

namespace App\Support;

use App\Models\CookingBatch;

/** Cooked / distributed / remaining / cost-per-portion for one batch (optionally one point). */
final class BatchStats
{
    public function __construct(
        public readonly int $cooked,
        public readonly int $distributed,
        public readonly int $remaining,
        public readonly ?int $costPerPortionMinor,
    ) {}

    public static function for(CookingBatch $batch): self
    {
        $distributed = $batch->distributedPortions();

        return new self(
            cooked: $batch->portions_cooked,
            distributed: $distributed,
            remaining: max(0, $batch->portions_cooked - $distributed),
            costPerPortionMinor: self::costPerPortion($batch->total_cost_minor, $batch->portions_cooked),
        );
    }

    /** Integer half-up division; null when nothing was cooked. */
    public static function costPerPortion(int $totalCostMinor, int $portions): ?int
    {
        if ($portions <= 0) {
            return null;
        }

        return intdiv($totalCostMinor * 2 + $portions, $portions * 2);
    }
}
