<?php

namespace App\Actions\Batches;

use App\Enums\BatchStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\CookingBatch;
use App\Support\BatchStats;
use Illuminate\Support\Facades\DB;

/** Moves a batch one step forward: planned → cooking → distributing → closed. */
class AdvanceBatch
{
    public function handle(CookingBatch $batch, BatchStatus $to): CookingBatch
    {
        if ($batch->status->next() !== $to) {
            throw new BusinessRuleException(__('takiya.errors.invalid_transition', [
                'from' => $batch->status->label(), 'to' => $to->label(),
            ]), 'status');
        }

        if ($to === BatchStatus::Distributing && ! $batch->allocations()->exists()) {
            throw new BusinessRuleException(__('takiya.errors.no_allocations'), 'allocations');
        }

        return DB::transaction(function () use ($batch, $to) {
            $batch->status = $to;
            if ($to === BatchStatus::Distributing) {
                $batch->distribution_started_at = now();
            }
            if ($to === BatchStatus::Closed) {
                $this->snapshot($batch);
                $batch->closed_at = now();
            }
            $batch->save();

            return $batch;
        });
    }

    /** Closing numbers: cooked, distributed, remaining, cost per portion (also refreshed by late claims). */
    public function snapshot(CookingBatch $batch): void
    {
        $stats = BatchStats::for($batch);
        $batch->portions_distributed = $stats->distributed;
        $batch->portions_remaining = $stats->remaining;
        $batch->cost_per_portion_minor = $stats->costPerPortionMinor;
    }
}
