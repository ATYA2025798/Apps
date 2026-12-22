<?php

namespace App\Queries;

use App\Enums\BatchStatus;
use App\Models\BatchAllocation;
use App\Models\CookingBatch;
use App\Models\DistributionPoint;
use App\Models\MealClaim;
use App\Support\BatchStats;
use Illuminate\Support\Collection;

/** One cooking day: what was cooked, what each point received and what is still waiting there. */
final class ServingDay
{
    /** @return Collection<int, string> days with cooked food (Y-m-d), oldest first */
    public function days(): Collection
    {
        return CookingBatch::query()->where('status', '!=', BatchStatus::Planned)->orderBy('date')->pluck('date')
            ->map(fn ($d) => $d->toDateString())->unique()->values();
    }

    /**
     * @return array{dishes: list<string>, batch: int|null, open: bool, cooked: int, taken: int, left: int, spare: int, cost_per_portion: int|null,
     *     points: list<array{id: int, name: string, allocated: int, taken: int, left: int}>}
     */
    public function get(string $date): array
    {
        $batches = CookingBatch::query()->whereDate('date', $date)->where('status', '!=', BatchStatus::Planned)->orderBy('id')->get();
        $ids = $batches->pluck('id');
        $allocated = BatchAllocation::query()->whereIn('batch_id', $ids)->selectRaw('point_id, sum(portions) as n')->groupBy('point_id')->pluck('n', 'point_id');
        $taken = MealClaim::query()->counted()->whereIn('batch_id', $ids)->selectRaw('point_id, sum(portions) as n')->groupBy('point_id')->pluck('n', 'point_id');
        $names = DistributionPoint::query()->withTrashed()->whereKey($allocated->keys())->orderBy('id')->pluck('name', 'id');
        $cooked = (int) $batches->sum('portions_cooked');
        $given = (int) $taken->sum();

        return [
            'dishes' => $batches->pluck('dish')->unique()->values()->all(),
            'batch' => $batches->count() === 1 ? $batches->first()->id : null,
            'open' => $batches->contains(fn (CookingBatch $b) => $b->status !== BatchStatus::Closed),
            'cooked' => $cooked,
            'taken' => $given,
            'left' => max(0, $cooked - $given),
            'spare' => max(0, $cooked - (int) $allocated->sum()),
            'cost_per_portion' => BatchStats::costPerPortion((int) $batches->sum('total_cost_minor'), $cooked),
            'points' => $names->map(fn (string $name, int $id) => [
                'id' => $id,
                'name' => $name,
                'allocated' => (int) $allocated[$id],
                'taken' => (int) ($taken[$id] ?? 0),
                'left' => max(0, (int) $allocated[$id] - (int) ($taken[$id] ?? 0)),
            ])->values()->all(),
        ];
    }
}
