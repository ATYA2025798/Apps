<?php

namespace App\Models;

use App\Enums\DriverSettlementStatus;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A driver's cash custody (عهدة). Opened automatically by the first delivered/returned order,
 * closed by the dispatcher when the cash is handed over. Totals are recomputed from its orders.
 */
class DriverSettlement extends Model
{
    use Auditable;

    protected $fillable = ['driver_id', 'date', 'notes'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'status' => DriverSettlementStatus::class,
            'orders_count' => 'integer',
            'collected_total' => 'integer',
            'fees_total' => 'integer',
            'driver_commission' => 'integer',
            'expected_handover' => 'integer',
            'received_amount' => 'integer',
            'difference' => 'integer',
            'closed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Driver, $this> */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class)->withTrashed();
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** @return BelongsTo<User, $this> */
    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function isOpen(): bool
    {
        return $this->status === DriverSettlementStatus::Open;
    }

    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        if ($user->isStaff()) {
            return $q;
        }

        return $q->where('driver_id', $user->driver?->id ?? 0);
    }
}
