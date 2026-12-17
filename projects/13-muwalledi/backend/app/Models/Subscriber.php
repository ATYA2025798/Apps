<?php

namespace App\Models;

use App\Enums\BillingType;
use App\Enums\SubscriberCategory;
use App\Enums\SubscriberStatus;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Subscriber extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['account_no', 'name', 'phone', 'address', 'lat', 'lng', 'line_id', 'category', 'billing_type',
        'contracted_amperes', 'status', 'route_order', 'user_id'];

    protected function casts(): array
    {
        return [
            'category' => SubscriberCategory::class,
            'billing_type' => BillingType::class,
            'status' => SubscriberStatus::class,
            'contracted_amperes' => 'integer',
            'route_order' => 'integer',
            'lat' => 'float',
            'lng' => 'float',
        ];
    }

    /** @return BelongsTo<Line, $this> */
    public function line(): BelongsTo
    {
        return $this->belongsTo(Line::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Meter, $this> */
    public function meters(): HasMany
    {
        return $this->hasMany(Meter::class);
    }

    /** @return HasOne<Meter, $this> */
    public function activeMeter(): HasOne
    {
        return $this->hasOne(Meter::class)->whereNull('removed_at')->latestOfMany('installed_at');
    }

    /** @return HasMany<MeterReading, $this> */
    public function readings(): HasMany
    {
        return $this->hasMany(MeterReading::class);
    }

    /** @return HasOne<MeterReading, $this> */
    public function latestReading(): HasOne
    {
        return $this->hasOne(MeterReading::class)->ofMany(['read_at' => 'max', 'id' => 'max']);
    }

    /** @return HasMany<Bill, $this> */
    public function bills(): HasMany
    {
        return $this->hasMany(Bill::class);
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** @return HasMany<LedgerEntry, $this> */
    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }

    /** @return HasMany<ServiceOrder, $this> */
    public function serviceOrders(): HasMany
    {
        return $this->hasMany(ServiceOrder::class);
    }

    /** Balance = Σ ledger entries. Positive = the subscriber owes; negative = credit. */
    public function balance(): int
    {
        return (int) $this->ledgerEntries()->sum('amount_minor');
    }

    /** Adds `balance_minor` to each row (one query). */
    public function scopeWithBalance(Builder $q): Builder
    {
        return $q->addSelect(['balance_minor' => LedgerEntry::query()
            ->selectRaw('COALESCE(SUM(amount_minor), 0)')
            ->whereColumn('ledger_entries.subscriber_id', 'subscribers.id')]);
    }

    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        if ($user->isStaff()) {
            return $q;
        }
        if ($user->isCollector()) {
            return $q->whereIn('line_id', Line::query()->forCollector($user)->select('id'));
        }

        return $q->where('user_id', $user->id);
    }

    public function isCollectorOf(User $user): bool
    {
        return $user->isCollector() && (int) $this->line?->collector_id === (int) $user->id;
    }
}
