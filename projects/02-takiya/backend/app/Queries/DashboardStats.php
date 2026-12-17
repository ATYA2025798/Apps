<?php

namespace App\Queries;

use App\Enums\BatchStatus;
use App\Enums\ConflictStatus;
use App\Models\BatchAllocation;
use App\Models\CookingBatch;
use App\Models\InventoryItem;
use App\Models\MealClaim;
use App\Support\BatchStats;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

final class DashboardStats
{
    /** Batches of "today" in Gaza time, excluding planned ones. */
    public function todayBatches(): Collection
    {
        return CookingBatch::query()->whereDate('date', now('Asia/Gaza')->toDateString())
            ->where('status', '!=', BatchStatus::Planned)->get();
    }

    /** @return array{cooked: int, distributed: int, remaining: int, cost_per_portion: int|null, conflicts: int, low_stock: int} */
    public function today(): array
    {
        $batches = $this->todayBatches();
        $cooked = (int) $batches->sum('portions_cooked');
        $distributed = (int) $batches->sum(fn (CookingBatch $b) => $b->distributedPortions());

        return [
            'cooked' => $cooked,
            'distributed' => $distributed,
            'remaining' => max(0, $cooked - $distributed),
            'cost_per_portion' => BatchStats::costPerPortion((int) $batches->sum('total_cost_minor'), $cooked),
            'conflicts' => MealClaim::query()->where('conflict_flag', true)->where('conflict_status', ConflictStatus::Pending)->count(),
            'low_stock' => InventoryItem::query()->low()->count(),
        ];
    }

    /** @return list<array{point: string, allocated: int, distributed: int, remaining: int}> */
    public function todayByPoint(): array
    {
        $ids = $this->todayBatches()->pluck('id');

        return BatchAllocation::query()->with(['point', 'batch'])->whereIn('batch_id', $ids)->get()
            ->groupBy('point_id')
            ->map(function (Collection $rows) {
                $allocated = (int) $rows->sum('portions');
                $distributed = (int) $rows->sum(fn (BatchAllocation $a) => $a->batch->distributedPortions($a->point_id));

                return [
                    'point' => (string) $rows->first()->point?->name,
                    'allocated' => $allocated,
                    'distributed' => $distributed,
                    'remaining' => max(0, $allocated - $distributed),
                ];
            })->values()->all();
    }

    /** @return array{labels: list<string>, cooked: list<int>, distributed: list<int>} last 30 days */
    public function last30Days(): array
    {
        $start = now('Asia/Gaza')->subDays(29)->startOfDay();
        $batches = CookingBatch::query()->whereDate('date', '>=', $start->toDateString())
            ->where('status', '!=', BatchStatus::Planned)->get()->groupBy(fn ($b) => $b->date->toDateString());

        $labels = $cooked = $distributed = [];
        for ($d = $start->copy(); $d->lte(now('Asia/Gaza')); $d->addDay()) {
            $key = $d->toDateString();
            $day = $batches->get($key, collect());
            $labels[] = Carbon::parse($key)->format('m/d');
            $cooked[] = (int) $day->sum('portions_cooked');
            $distributed[] = (int) $day->sum(fn (CookingBatch $b) => $b->status === BatchStatus::Closed ? (int) $b->portions_distributed : $b->distributedPortions());
        }

        return compact('labels', 'cooked', 'distributed');
    }
}
