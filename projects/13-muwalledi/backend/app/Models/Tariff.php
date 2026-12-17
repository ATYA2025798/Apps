<?php

namespace App\Models;

use App\Enums\BillingType;
use App\Enums\Currency;
use App\Enums\PeriodType;
use App\Enums\SubscriberCategory;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * metered: price per kWh · ampere: price per contracted ampere per period · flat: amount per period.
 * The tariff in force for a period is the latest one with effective_from ≤ the period's end.
 */
class Tariff extends Model
{
    use Auditable, HasFactory;

    protected $fillable = ['billing_type', 'category', 'period_type', 'price_minor', 'currency', 'effective_from', 'notes'];

    protected function casts(): array
    {
        return [
            'billing_type' => BillingType::class,
            'category' => SubscriberCategory::class,
            'period_type' => PeriodType::class,
            'currency' => Currency::class,
            'effective_from' => 'date',
            'price_minor' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Tariff $t) {
            if ($t->billing_type === BillingType::Metered) {
                $t->period_type = null;
            }
        });
    }

    /** Metered tariffs above the official cap are allowed but flagged. */
    public function exceedsCap(): bool
    {
        return $this->billing_type === BillingType::Metered && $this->price_minor > Setting::int('official_cap_per_kwh');
    }
}
