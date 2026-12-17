<?php

namespace App\Actions\Inventory;

use App\Enums\MovementSource;
use App\Enums\MovementType;
use App\Exceptions\BusinessRuleException;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Support\Qty;
use Illuminate\Support\Facades\DB;

class RecordInventoryMovement
{
    /**
     * @param  array{item_id: int, type: MovementType|string, source: MovementSource|string, quantity: string|int|float,
     *   unit_cost_minor?: int|null, batch_id?: int|null, donation_id?: int|null, user_id?: int|null, note?: string|null, occurred_at?: mixed}  $data
     */
    public function handle(array $data): InventoryMovement
    {
        $type = $data['type'] instanceof MovementType ? $data['type'] : MovementType::from($data['type']);
        $source = $data['source'] instanceof MovementSource ? $data['source'] : MovementSource::from($data['source']);
        $qty = Qty::toMilli($data['quantity']);
        if ($qty <= 0) {
            throw new BusinessRuleException(__('takiya.errors.quantity_positive'), 'quantity');
        }
        if ($source === MovementSource::BatchUsage && $type !== MovementType::Out) {
            throw new BusinessRuleException(__('takiya.errors.usage_is_out'), 'type');
        }
        if (in_array($source, [MovementSource::Purchase, MovementSource::Donation], true) && $type !== MovementType::In) {
            throw new BusinessRuleException(__('takiya.errors.purchase_is_in'), 'type');
        }

        return DB::transaction(function () use ($data, $type, $source, $qty) {
            $item = InventoryItem::query()->lockForUpdate()->findOrFail($data['item_id']);
            $current = Qty::toMilli($item->quantity);
            if ($type === MovementType::Out && $qty > $current) {
                throw new BusinessRuleException(__('takiya.errors.insufficient_stock', [
                    'item' => $item->name, 'available' => Qty::display(Qty::fromMilli($current)), 'unit' => $item->unit,
                ]), 'quantity');
            }
            $item->quantity = Qty::fromMilli($type === MovementType::In ? $current + $qty : $current - $qty);
            $item->save();

            return InventoryMovement::query()->create([
                'item_id' => $item->id,
                'type' => $type,
                'source' => $source,
                'quantity' => Qty::fromMilli($qty),
                'unit_cost_minor' => $data['unit_cost_minor'] ?? null,
                'batch_id' => $data['batch_id'] ?? null,
                'donation_id' => $data['donation_id'] ?? null,
                'user_id' => $data['user_id'] ?? auth()->id(),
                'note' => $data['note'] ?? null,
                'occurred_at' => $data['occurred_at'] ?? now(),
            ]);
        });
    }
}
