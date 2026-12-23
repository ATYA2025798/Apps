<?php

namespace App\Models;

use App\Casts\DateString;
use App\Enums\BookingStatus;
use App\Enums\Currency;
use App\Enums\SubscriptionStatus;
use App\Models\Concerns\Auditable;
use App\Support\Clock;
use App\Support\Money;
use Database\Factories\SubscriptionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Subscription extends Model
{
    /** @use HasFactory<SubscriptionFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['member_id', 'plan_id', 'start_date', 'end_date', 'status', 'frozen_days_used', 'price_minor',
        'discount_minor', 'currency', 'cancelled_at', 'reminded_at', 'notes', 'created_by'];

    /** Any change re-publishes the member to offline scanners (reception/members?updated_since). */
    protected $touches = ['member'];

    protected function casts(): array
    {
        return [
            'status' => SubscriptionStatus::class,
            'currency' => Currency::class,
            'start_date' => DateString::class,
            'end_date' => DateString::class,
            'cancelled_at' => 'datetime',
            'reminded_at' => 'datetime',
            'push_reminded_for' => DateString::class,
            'price_minor' => 'integer',
            'discount_minor' => 'integer',
            'frozen_days_used' => 'integer',
        ];
    }

    public function dueMinor(): int
    {
        return max(0, $this->price_minor - $this->discount_minor);
    }

    /**
     * Paid so far, in this subscription's currency. A payment in another currency counts by its ILS value
     * (snapshot rate at payment time) converted with the current rate of the subscription currency.
     */
    public function paidMinor(): int
    {
        $payments = $this->relationLoaded('payments') ? $this->payments : $this->payments()->get();
        $rate = $this->currency === Currency::ILS ? '1' : (string) Setting::get(strtolower($this->currency->value).'_to_ils');

        return (int) $payments->sum(fn (Payment $p) => $p->currency === $this->currency
            ? $p->amount_minor
            : Money::fromIlsMinor($p->amount_ils_minor, $this->currency, $rate));
    }

    public function balanceMinor(): int
    {
        return $this->dueMinor() - $this->paidMinor();
    }

    /** Not fully paid, with payments in any currency (the same conversion as balanceMinor()). */
    public function scopeUnpaid(Builder $q): void
    {
        $per = fn (Currency $c) => $c->minorUnit() / (100 * max(0.000001, (float) Setting::get(strtolower($c->value).'_to_ils')));
        $q->where('status', '!=', SubscriptionStatus::Cancelled->value)->whereRaw("(price_minor - discount_minor) > (
            select coalesce(sum(case when payments.currency = subscriptions.currency then payments.amount_minor
                else round(payments.amount_ils_minor * (case subscriptions.currency when 'USD' then ? when 'JOD' then ? else 1 end)) end), 0)
            from payments where payments.subscription_id = subscriptions.id and payments.deleted_at is null)", [$per(Currency::USD), $per(Currency::JOD)]);
    }

    public function daysLeft(?string $today = null): int
    {
        $today ??= Clock::today();

        return max(0, Clock::daysBetween(max($today, $this->start_date), $this->end_date) + 1);
    }

    public function freezeDaysAvailable(): int
    {
        return max(0, (int) $this->plan->max_freeze_days - $this->frozen_days_used);
    }

    /** Group-class credits consumed: live bookings + late cancellations (no refund). */
    public function creditsUsed(): int
    {
        return $this->bookings()
            ->where(fn ($q) => $q->where('status', '!=', BookingStatus::Cancelled->value)->orWhere('credit_refunded', false))
            ->count();
    }

    /** @return array{limit: int|null, used: int, remaining: int|null} */
    public function credits(): array
    {
        $limit = $this->plan->class_limit;
        $used = $this->creditsUsed();

        return ['limit' => $limit, 'used' => $used, 'remaining' => $limit === null ? null : max(0, $limit - $used)];
    }

    public function isFrozenOn(string $date): bool
    {
        $freezes = $this->relationLoaded('freezes') ? $this->freezes : $this->freezes()->get();

        return $freezes->contains(fn (SubscriptionFreeze $f) => $f->from_date <= $date && $f->to_date >= $date);
    }

    /** @return array{id: int, status: string, start_date: string, end_date: string, freezes: list<array{0: string, 1: string}>} */
    public function snapshot(): array
    {
        $freezes = $this->relationLoaded('freezes') ? $this->freezes : $this->freezes()->get();

        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'freezes' => $freezes->map(fn (SubscriptionFreeze $f) => [$f->from_date, $f->to_date])->values()->all(),
        ];
    }

    /** @return BelongsTo<Member, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class)->withTrashed();
    }

    /** @return BelongsTo<Plan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class)->withTrashed();
    }

    /** @return HasMany<SubscriptionFreeze, $this> */
    public function freezes(): HasMany
    {
        return $this->hasMany(SubscriptionFreeze::class)->orderBy('from_date');
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** @return HasMany<Booking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
