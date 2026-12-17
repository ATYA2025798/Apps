<?php

namespace App\Models;

use App\Enums\MerchantSettlementStatus;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** What the company owes a merchant for a period: COD collected − merchant-paid fees − return fees. */
class MerchantSettlement extends Model
{
    use Auditable;

    protected $fillable = ['merchant_id', 'period_from', 'period_to', 'payment_reference'];

    protected function casts(): array
    {
        return [
            'period_from' => 'date',
            'period_to' => 'date',
            'status' => MerchantSettlementStatus::class,
            'orders_count' => 'integer',
            'cod_collected' => 'integer',
            'fees_deducted' => 'integer',
            'return_fees' => 'integer',
            'payable' => 'integer',
            'paid_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Merchant, $this> */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class)->withTrashed();
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        if ($user->isStaff()) {
            return $q;
        }

        return $q->where('merchant_id', $user->isMerchant() ? ($user->merchant_id ?? 0) : 0);
    }
}
