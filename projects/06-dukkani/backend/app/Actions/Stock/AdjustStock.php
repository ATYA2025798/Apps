<?php

namespace App\Actions\Stock;

use App\Enums\StockReason;
use App\Exceptions\BusinessRuleException;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\Qty;
use Illuminate\Support\Facades\DB;

/** Manual stock change: `adjust` (count correction, ±) or `damage` (spoiled/broken, always −). */
class AdjustStock
{
    public function handle(Product $product, User $by, StockReason $reason, string|int|float $qty, ?string $note = null): StockMovement
    {
        if (! in_array($reason, [StockReason::Adjust, StockReason::Damage], true)) {
            throw new BusinessRuleException(__('dukkani.errors.bad_reason'), 'reason');
        }
        $milli = Qty::toMilli((string) $qty);
        if ($milli === 0) {
            throw new BusinessRuleException(__('dukkani.errors.amount_nonzero'), 'qty');
        }
        if ($reason === StockReason::Damage) {
            $milli = -abs($milli);
        }

        return DB::transaction(function () use ($product, $by, $reason, $milli, $note) {
            Product::withTrashed()->whereKey($product->id)->increment('stock_milli', $milli);

            return StockMovement::query()->create([
                'shop_id' => $product->shop_id, 'product_id' => $product->id, 'qty_milli' => $milli,
                'reason' => $reason, 'user_id' => $by->id, 'note' => $note,
            ]);
        });
    }
}
