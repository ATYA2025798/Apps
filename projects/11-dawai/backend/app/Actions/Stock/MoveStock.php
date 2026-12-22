<?php

namespace App\Actions\Stock;

use App\Enums\MovementType;
use App\Exceptions\BusinessRuleException;
use App\Models\Batch;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * The only place a batch quantity changes: applies a signed delta and writes the movement.
 * Callers run inside a DB transaction and pass a batch locked for update. Quantity never goes below zero.
 */
class MoveStock
{
    public function handle(Batch $batch, MovementType $type, int $delta, ?User $user = null, ?string $reason = null,
        ?Model $source = null, ?string $clientUuid = null): StockMovement
    {
        if ($delta === 0) {
            throw new BusinessRuleException(__('dawai.errors.zero_quantity'), 'quantity');
        }
        $dir = $type->direction();
        if (($dir > 0 && $delta < 0) || ($dir < 0 && $delta > 0)) {
            throw new BusinessRuleException(__('dawai.errors.bad_direction'), 'quantity');
        }
        if ($batch->quantity + $delta < 0) {
            throw new BusinessRuleException(__('dawai.errors.negative_stock', ['available' => $batch->quantity]), 'quantity');
        }

        $batch->quantity += $delta;
        $batch->save();

        return StockMovement::query()->create([
            'pharmacy_id' => $batch->pharmacy_id,
            'batch_id' => $batch->id,
            'type' => $type,
            'quantity' => $delta,
            'reason' => $reason,
            'user_id' => $user?->id,
            'source_type' => $source?->getMorphClass(),
            'source_id' => $source?->getKey(),
            'client_uuid' => $clientUuid,
        ]);
    }
}
