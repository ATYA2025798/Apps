<?php

namespace App\Actions\Patient;

use App\Models\Batch;
use Illuminate\Support\Collection;

/** Sellable packs per pharmacy for a set of medicines: unexpired batches, minus reserved packs. */
final class Stock
{
    /**
     * @param  list<int>  $medicineIds
     * @return Collection<int, int> pharmacy_id => sellable packs (only > 0)
     */
    public static function sellableByPharmacy(array $medicineIds): Collection
    {
        return Batch::query()->whereIn('medicine_id', $medicineIds)->unexpired()
            ->selectRaw('pharmacy_id, SUM(quantity - reserved_qty) as qty')
            ->groupBy('pharmacy_id')->havingRaw('SUM(quantity - reserved_qty) > 0')
            ->pluck('qty', 'pharmacy_id')->map(fn ($q) => (int) $q);
    }
}
