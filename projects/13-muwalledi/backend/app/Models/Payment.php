<?php

namespace App\Models;

use App\Enums\Currency;
use App\Enums\PaymentMethod;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\Immutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** amount_minor is in the base currency; received_* keep what was physically handed over. */
class Payment extends Model
{
    use Auditable, Immutable;

    protected $fillable = ['receipt_no', 'subscriber_id', 'amount_minor', 'currency', 'received_currency', 'received_amount_minor',
        'exchange_rate', 'method', 'reference', 'collector_id', 'recorded_by', 'paid_at', 'client_uuid', 'notes',
        'reversed_at', 'reversed_by', 'reversal_reason'];

    /** Only the cancellation mark may change; see ReversePayment. @return list<string> */
    public function mutableColumns(): array
    {
        return ['reversed_at', 'reversed_by', 'reversal_reason'];
    }

    /** Payments that count: not cancelled. */
    public function scopeValid(Builder $q): Builder
    {
        return $q->whereNull('reversed_at');
    }

    protected function casts(): array
    {
        return [
            'currency' => Currency::class,
            'received_currency' => Currency::class,
            'method' => PaymentMethod::class,
            'paid_at' => 'datetime',
            'reversed_at' => 'datetime',
            'amount_minor' => 'integer',
            'received_amount_minor' => 'integer',
        ];
    }

    /** @return BelongsTo<Subscriber, $this> */
    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(Subscriber::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function collector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collector_id');
    }

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /** @return HasMany<PaymentAllocation, $this> */
    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }
}
