<?php

namespace App\Queries;

use App\Enums\BatchStatus;
use App\Models\CookingBatch;
use Illuminate\Support\Carbon;

final class DashboardStats
{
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
