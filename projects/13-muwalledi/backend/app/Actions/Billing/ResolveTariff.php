<?php

namespace App\Actions\Billing;

use App\Enums\BillingType;
use App\Enums\PeriodType;
use App\Enums\SubscriberCategory;
use App\Models\Tariff;
use Carbon\CarbonInterface;

/** Tariff in force at the period end: latest effective_from ≤ $at for (billing type, category[, period type]). */
class ResolveTariff
{
    /** @var array<string, Tariff|null> */
    private array $cache = [];

    public function handle(BillingType $type, SubscriberCategory $category, PeriodType $periodType, CarbonInterface $at): ?Tariff
    {
        $key = implode('|', [$type->value, $category->value, $periodType->value, $at->format('Y-m-d')]);

        return $this->cache[$key] ??= Tariff::query()
            ->where('billing_type', $type->value)
            ->where('category', $category->value)
            ->when($type !== BillingType::Metered, fn ($q) => $q->where('period_type', $periodType->value))
            ->whereDate('effective_from', '<=', $at->format('Y-m-d'))
            ->orderByDesc('effective_from')->orderByDesc('id')
            ->first();
    }
}
