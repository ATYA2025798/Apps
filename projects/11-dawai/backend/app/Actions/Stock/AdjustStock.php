<?php

namespace App\Actions\Stock;

use App\Actions\Patient\NotifyAvailability;
use App\Enums\MovementType;
use App\Exceptions\BusinessRuleException;
use App\Models\Batch;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Stock count correction or customer return on one batch (signed). Never below zero, never below the reserved quantity. */
class AdjustStock
{
    public function __construct(private MoveStock $move, private NotifyAvailability $notify) {}

    public function handle(User $user, Batch $batch, int $delta, string $reason, MovementType $type = MovementType::Adjust): Batch
    {
        if (! in_array($type, [MovementType::Adjust, MovementType::Return], true)) {
            throw new BusinessRuleException(__('dawai.errors.bad_direction'), 'type');
        }
        if ($type === MovementType::Return && $delta <= 0) {
            throw new BusinessRuleException(__('dawai.errors.bad_direction'), 'quantity');
        }
        if (trim($reason) === '') {
            throw new BusinessRuleException(__('dawai.errors.reason_required'), 'reason');
        }

        $batch = DB::transaction(function () use ($user, $batch, $delta, $reason, $type) {
            $locked = Batch::query()->lockForUpdate()->findOrFail($batch->id);
            if ($locked->quantity + $delta < $locked->reserved_qty) {
                throw new BusinessRuleException(__('dawai.errors.below_reserved', ['reserved' => $locked->reserved_qty]), 'quantity');
            }
            $this->move->handle($locked, $type, $delta, $user, $reason);

            return $locked;
        });

        if ($delta > 0) {
            $this->notify->handle($batch->pharmacy, $batch->medicine);
        }

        return $batch->refresh();
    }
}
