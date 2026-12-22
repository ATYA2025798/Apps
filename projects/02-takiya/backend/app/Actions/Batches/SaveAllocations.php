<?php

namespace App\Actions\Batches;

use App\Enums\BatchStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\CookingBatch;
use App\Models\DistributionPoint;
use Illuminate\Support\Facades\DB;

class SaveAllocations
{
    /**
     * Replace the batch's allocations. The sum may not exceed the cooked portions.
     *
     * @param  array<int|string, int>  $portionsByPoint  point_id => portions
     */
    public function handle(CookingBatch $batch, array $portionsByPoint): CookingBatch
    {
        if ($batch->status === BatchStatus::Closed) {
            throw new BusinessRuleException(__('takiya.errors.batch_closed'), 'batch');
        }
        $portionsByPoint = array_filter(array_map('intval', $portionsByPoint), fn ($p) => $p > 0);
        if (array_sum($portionsByPoint) > $batch->portions_cooked) {
            throw new BusinessRuleException(__('takiya.errors.allocation_exceeds', [
                'sum' => array_sum($portionsByPoint), 'cooked' => $batch->portions_cooked,
            ]), 'allocations');
        }
        $known = DistributionPoint::query()->whereIn('id', array_keys($portionsByPoint))->count();
        if ($known !== count($portionsByPoint)) {
            throw new BusinessRuleException(__('takiya.errors.unknown_point'), 'allocations');
        }

        $serving = $batch->claims()->whereNotIn('point_id', array_keys($portionsByPoint))->with('point')->first();
        if ($serving) {
            throw new BusinessRuleException(__('takiya.errors.point_serving', ['point' => $serving->point?->name]), 'allocations');
        }

        return DB::transaction(function () use ($batch, $portionsByPoint) {
            $batch->allocations()->whereNotIn('point_id', array_keys($portionsByPoint))->delete();
            foreach ($portionsByPoint as $pointId => $portions) {
                $batch->allocations()->updateOrCreate(['point_id' => $pointId], ['portions' => $portions]);
            }

            return $batch->load('allocations');
        });
    }
}
