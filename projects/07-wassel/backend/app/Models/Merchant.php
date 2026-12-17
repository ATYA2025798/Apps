<?php

namespace App\Models;

use App\Enums\FeePayer;
use App\Models\Concerns\Auditable;
use Database\Factories\MerchantFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Merchant extends Model
{
    /** @use HasFactory<MerchantFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['name', 'phone', 'pickup_address', 'zone_id', 'fee_override', 'default_fee_payer', 'is_active', 'notes'];

    protected function casts(): array
    {
        return ['fee_override' => 'integer', 'default_fee_payer' => FeePayer::class, 'is_active' => 'boolean'];
    }

    /** @return BelongsTo<Zone, $this> */
    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** @return HasMany<MerchantSettlement, $this> */
    public function settlements(): HasMany
    {
        return $this->hasMany(MerchantSettlement::class);
    }

    /** @return HasMany<User, $this> */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** Delivery fee for an order to this zone: the agreed flat fee if any, else the zone fee. */
    public function feeFor(Zone $zone): int
    {
        return $this->fee_override ?? $zone->delivery_fee;
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        return $user->isMerchant() ? $q->whereKey($user->merchant_id ?? 0) : $q;
    }
}
