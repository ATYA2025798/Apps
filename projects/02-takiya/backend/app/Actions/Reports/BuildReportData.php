<?php

namespace App\Actions\Reports;

use App\Enums\BatchStatus;
use App\Enums\DonationType;
use App\Models\CookingBatch;
use App\Models\Donation;
use App\Models\MealClaim;
use App\Models\PublicReport;
use Illuminate\Support\Carbon;

/**
 * Aggregated, anonymous numbers for donors. By design this never selects
 * household names, phones, card numbers or QR tokens — only counts and sums.
 */
class BuildReportData
{
    /** @return array<string, mixed> */
    public function handle(PublicReport|array $period): array
    {
        [$from, $to, $donorId] = $period instanceof PublicReport
            ? [$period->period_from, $period->period_to, $period->donor_id]
            : [Carbon::parse($period['from']), Carbon::parse($period['to']), $period['donor_id'] ?? null];

        $batches = CookingBatch::query()
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $to->toDateString())
            ->whereIn('status', [BatchStatus::Distributing, BatchStatus::Closed])
            ->orderBy('date')
            ->get();
        $batchIds = $batches->pluck('id');

        $claims = MealClaim::query()->whereIn('batch_id', $batchIds)
            ->where(fn ($q) => $q->whereNull('conflict_status')->orWhere('conflict_status', '!=', 'voided'));

        $cooked = (int) $batches->sum('portions_cooked');
        $cost = (int) $batches->sum('total_cost_minor');

        $donations = Donation::query()
            ->whereDate('received_at', '>=', $from->toDateString())
            ->whereDate('received_at', '<=', $to->toDateString())
            ->when($donorId, fn ($q) => $q->where('donor_id', $donorId));

        $days = $batches->map(fn (CookingBatch $b) => [
            'id' => $b->id,
            'date' => $b->date->toDateString(),
            'dish' => $b->dish,
            'cooked' => $b->portions_cooked,
            'distributed' => $b->status === BatchStatus::Closed ? (int) $b->portions_distributed : $b->distributedPortions(),
            'photos' => array_values($b->photos ?? []),
        ])->values()->all();

        return [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'batches' => $batches->count(),
            // Several batches can be cooked on the same day: "cooking days" counts distinct dates.
            'cooking_days' => $batches->map(fn (CookingBatch $b) => $b->date->toDateString())->unique()->count(),
            'portions_cooked' => $cooked,
            'portions_distributed' => (int) (clone $claims)->sum('portions'),
            'households_served' => (int) (clone $claims)->distinct()->count('household_id'),
            'points' => (int) (clone $claims)->distinct()->count('point_id'),
            'total_cost_minor' => $cost,
            'cost_per_portion_minor' => $cooked > 0 ? intdiv($cost * 2 + $cooked, $cooked * 2) : null,
            'cash_donations_ils_minor' => (int) (clone $donations)->where('type', DonationType::Cash)->sum('amount_ils_minor'),
            'in_kind_donations' => (int) (clone $donations)->where('type', DonationType::InKind)->count(),
            'days' => $days,
        ];
    }
}
