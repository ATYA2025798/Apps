<?php

namespace App\Models;

use App\Enums\Currency;
use App\Enums\LimitOverride;
use App\Enums\PaymentMethod;
use App\Models\Concerns\BelongsToShop;
use App\Models\Concerns\Immutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** A receipt. Immutable once recorded (only its number and the owner's review stamp may be set later). */
class Sale extends Model
{
    use BelongsToShop, Immutable;

    protected $fillable = ['shop_id', 'number', 'cashier_id', 'customer_id', 'cash_session_id', 'subtotal_minor',
        'discount_minor', 'total_minor', 'cost_minor', 'payment_method', 'paid_cash_minor', 'paid_app_minor',
        'debt_minor', 'currency', 'exchange_rate', 'cash_foreign_minor', 'limit_override', 'client_uuid',
        'created_offline', 'sold_at'];

    protected function casts(): array
    {
        return [
            'payment_method' => PaymentMethod::class,
            'limit_override' => LimitOverride::class,
            'currency' => Currency::class,
            'created_offline' => 'boolean',
            'sold_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'subtotal_minor' => 'integer',
            'discount_minor' => 'integer',
            'total_minor' => 'integer',
            'cost_minor' => 'integer',
            'paid_cash_minor' => 'integer',
            'paid_app_minor' => 'integer',
            'debt_minor' => 'integer',
            'cash_foreign_minor' => 'integer',
        ];
    }

    /** @return list<string> */
    public function mutableColumns(): array
    {
        return ['number', 'reviewed_at', 'reviewed_by'];
    }

    public function scopeNeedsReview(Builder $q): Builder
    {
        return $q->where('limit_override', LimitOverride::Unverified->value)->whereNull('reviewed_at');
    }

    public function profitMinor(): int
    {
        return $this->total_minor - $this->cost_minor;
    }

    /** @return HasMany<SaleItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    /** @return BelongsTo<User, $this> */
    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    /** @return HasOne<LedgerEntry, $this> */
    public function debtEntry(): HasOne
    {
        return $this->hasOne(LedgerEntry::class)->whereNull('reverses_id');
    }
}
