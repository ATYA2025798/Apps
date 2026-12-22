<?php

namespace App\Queries;

use App\Enums\ExpiryBand;
use App\Models\Batch;
use App\Models\User;
use App\Support\Clock;
use Illuminate\Support\Collection;

/**
 * "Value at risk": stock that will expire within N days, valued at purchase price (what the pharmacy loses) and
 * at sale price. Expired stock still on the shelf (before the daily job zeroes it) is reported separately.
 */
class ExpiryReport
{
    /** @return array{at_risk_cost_minor:int, at_risk_sale_minor:int, at_risk_packs:int, expired_cost_minor:int, d30_cost_minor:int, d90_cost_minor:int, batches:int} */
    public function summary(?User $viewer, int $days = 90, ?int $pharmacyId = null): array
    {
        $rows = $this->rows($viewer, $days, $pharmacyId);
        $risk = $rows->filter(fn (Batch $b) => $b->band() !== ExpiryBand::Expired);

        return [
            'at_risk_cost_minor' => (int) $risk->sum(fn (Batch $b) => $b->quantity * $b->purchase_price_minor),
            'at_risk_sale_minor' => (int) $risk->sum(fn (Batch $b) => $b->quantity * $b->sale_price_minor),
            'at_risk_packs' => (int) $risk->sum('quantity'),
            'expired_cost_minor' => (int) $rows->filter(fn (Batch $b) => $b->band() === ExpiryBand::Expired)->sum(fn (Batch $b) => $b->quantity * $b->purchase_price_minor),
            'd30_cost_minor' => (int) $risk->filter(fn (Batch $b) => $b->band() === ExpiryBand::Within30)->sum(fn (Batch $b) => $b->quantity * $b->purchase_price_minor),
            'd90_cost_minor' => (int) $risk->filter(fn (Batch $b) => $b->band() === ExpiryBand::Within90)->sum(fn (Batch $b) => $b->quantity * $b->purchase_price_minor),
            'batches' => $risk->count(),
        ];
    }

    /** Batches with stock that expire within $days (and expired ones still holding stock), soonest first. @return Collection<int, Batch> */
    public function rows(?User $viewer, int $days = 90, ?int $pharmacyId = null): Collection
    {
        return Batch::query()
            ->when($viewer, fn ($q) => $q->visibleTo($viewer))
            ->when($pharmacyId, fn ($q) => $q->where('pharmacy_id', $pharmacyId))
            ->where('quantity', '>', 0)
            ->whereDate('expiry_date', '<=', Clock::today()->addDays($days)->toDateString())
            ->with(['medicine', 'pharmacy'])->orderBy('expiry_date')->get();
    }
}
