<?php

namespace App\Actions\Stock;

use App\Enums\StockReason;
use App\Exceptions\BusinessRuleException;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\Money;
use App\Support\Qty;
use Illuminate\Support\Facades\DB;

/**
 * A supplier invoice: adds stock and updates each product's weighted average cost:
 *   new_cost = (old_stock × old_cost + qty × unit_cost) / (old_stock + qty)
 * (when the old stock is zero or negative, the new unit cost simply replaces the old one).
 */
class RecordPurchase
{
    /**
     * @param array{supplier_id?: int|null, reference?: string|null, purchased_on?: string|null, note?: string|null,
     *              items: list<array{product_id: int, qty: string|int|float, unit_cost_minor: int}>} $data
     */
    public function handle(User $owner, array $data): Purchase
    {
        if (empty($data['items'])) {
            throw new BusinessRuleException(__('dukkani.errors.items_required'), 'items');
        }

        return DB::transaction(function () use ($owner, $data) {
            $purchase = Purchase::query()->create([
                'shop_id' => $owner->shop_id,
                'supplier_id' => $data['supplier_id'] ?? null,
                'user_id' => $owner->id,
                'reference' => $data['reference'] ?? null,
                'purchased_on' => $data['purchased_on'] ?? now('Asia/Gaza')->toDateString(),
                'note' => $data['note'] ?? null,
            ]);
            $total = 0;
            foreach ($data['items'] as $i => $item) {
                $product = Product::query()->where('shop_id', $owner->shop_id)->lockForUpdate()->find($item['product_id']);
                if (! $product) {
                    throw new BusinessRuleException(__('dukkani.errors.unknown_product'), "items.$i.product_id");
                }
                $qty = Qty::toMilli((string) $item['qty']);
                $unitCost = (int) $item['unit_cost_minor'];
                if ($qty <= 0 || $unitCost < 0) {
                    throw new BusinessRuleException(__('dukkani.errors.qty_positive'), "items.$i.qty");
                }
                $line = Money::lineTotal($qty, $unitCost);
                $total += $line;
                $purchase->items()->create([
                    'product_id' => $product->id, 'qty_milli' => $qty, 'unit_cost_minor' => $unitCost, 'line_total_minor' => $line,
                ]);
                $product->cost_minor = self::averageCost($product->stock_milli, $product->cost_minor, $qty, $unitCost);
                $product->stock_milli += $qty;
                $product->save();
                StockMovement::query()->create([
                    'shop_id' => $owner->shop_id, 'product_id' => $product->id, 'qty_milli' => $qty,
                    'reason' => StockReason::Purchase, 'purchase_id' => $purchase->id, 'user_id' => $owner->id,
                ]);
            }
            $purchase->update(['total_minor' => $total]);

            return $purchase;
        });
    }

    public static function averageCost(int $oldStockMilli, int $oldCost, int $qtyMilli, int $unitCost): int
    {
        if ($oldStockMilli <= 0) {
            return $unitCost;
        }
        $num = $oldStockMilli * $oldCost + $qtyMilli * $unitCost;
        $den = $oldStockMilli + $qtyMilli;

        return intdiv($num + intdiv($den, 2), $den);
    }
}
