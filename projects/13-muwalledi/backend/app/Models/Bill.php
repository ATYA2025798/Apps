<?php

namespace App\Models;

use App\Enums\BillingType;
use App\Enums\BillStatus;
use App\Enums\Currency;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bill extends Model
{
    use Auditable;

    protected $fillable = ['number', 'subscriber_id', 'billing_period_id', 'billing_type', 'previous_reading', 'current_reading',
        'consumption_kwh', 'amperes', 'tariff_id', 'unit_price_minor', 'amount_minor', 'previous_balance_minor', 'total_minor',
        'paid_minor', 'currency', 'due_date', 'status', 'above_cap'];

    protected function casts(): array
    {
        return [
            'billing_type' => BillingType::class,
            'status' => BillStatus::class,
            'currency' => Currency::class,
            'due_date' => 'date',
            'above_cap' => 'boolean',
            'amount_minor' => 'integer',
            'paid_minor' => 'integer',
            'total_minor' => 'integer',
            'previous_balance_minor' => 'integer',
            'unit_price_minor' => 'integer',
            'consumption_kwh' => 'integer',
        ];
    }

    /** @return BelongsTo<Subscriber, $this> */
    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(Subscriber::class)->withTrashed();
    }

    /** @return BelongsTo<BillingPeriod, $this> */
    public function period(): BelongsTo
    {
        return $this->belongsTo(BillingPeriod::class, 'billing_period_id');
    }

    /** @return BelongsTo<Tariff, $this> */
    public function tariff(): BelongsTo
    {
        return $this->belongsTo(Tariff::class);
    }

    /** @return HasMany<PaymentAllocation, $this> */
    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function outstanding(): int
    {
        return max(0, $this->amount_minor - $this->paid_minor);
    }

    public function scopeOpen(Builder $q): Builder
    {
        return $q->whereIn('status', [BillStatus::Unpaid->value, BillStatus::Partial->value]);
    }
}
