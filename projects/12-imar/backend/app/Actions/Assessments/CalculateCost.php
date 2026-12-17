<?php

namespace App\Actions\Assessments;

use App\Enums\DamageLevel;
use App\Exceptions\BusinessRuleException;
use App\Models\BoqItem;
use App\Support\Money;

/**
 * Cost estimate (spec §3): Σ (quantity × unit price) over the BOQ lines.
 * "none" has no cost; "total" damage ignores itemised lines and uses the rebuild template: unit floor area × rebuild price per m².
 */
final class CalculateCost
{
    /**
     * @param  list<array{boq_item_id?: int, code?: string, quantity: float|int|string}>  $lines
     * @return array{lines: list<array{boq_item_id: int, quantity: float, unit_price: int, total: int}>, total: int}
     */
    public function handle(DamageLevel $level, float $areaM2, array $lines): array
    {
        if ($level === DamageLevel::None) {
            return ['lines' => [], 'total' => 0]; // nothing to repair
        }
        if ($level->needsRebuild()) {
            $rebuild = BoqItem::rebuild();
            if (! $rebuild) {
                throw new BusinessRuleException(__('imar.errors.rebuild_item_missing'), 'items');
            }
            if ($areaM2 <= 0) {
                throw new BusinessRuleException(__('imar.errors.area_required_for_rebuild'), 'unit.area_m2');
            }
            $lines = [['boq_item_id' => $rebuild->id, 'quantity' => $areaM2]];
        }

        $ids = array_filter(array_map(fn ($l) => $l['boq_item_id'] ?? null, $lines));
        $codes = array_filter(array_map(fn ($l) => $l['code'] ?? null, $lines));
        $catalogue = BoqItem::query()->active()
            ->where(fn ($q) => $q->whereIn('id', $ids ?: [0])->orWhereIn('code', $codes ?: ['']))
            ->get();
        $byId = $catalogue->keyBy('id');
        $byCode = $catalogue->keyBy('code');

        $out = [];
        $merged = [];
        foreach ($lines as $line) {
            $item = isset($line['boq_item_id']) ? $byId->get((int) $line['boq_item_id']) : $byCode->get((string) ($line['code'] ?? ''));
            if (! $item) {
                throw new BusinessRuleException(__('imar.errors.boq_item_unknown'), 'items');
            }
            $qty = round((float) $line['quantity'], 2);
            if ($qty <= 0) {
                throw new BusinessRuleException(__('imar.errors.quantity_positive'), 'items');
            }
            // The same item twice is summed into one line.
            $merged[$item->id] = round(($merged[$item->id] ?? 0) + $qty, 2);
        }
        $total = 0;
        foreach ($merged as $id => $qty) {
            $price = (int) $catalogue->firstWhere('id', $id)->unit_price;
            $lineTotal = Money::lineTotal($qty, $price);
            $out[] = ['boq_item_id' => $id, 'quantity' => $qty, 'unit_price' => $price, 'total' => $lineTotal];
            $total += $lineTotal;
        }

        return ['lines' => $out, 'total' => $total];
    }
}
