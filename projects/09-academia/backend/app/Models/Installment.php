<?php

namespace App\Models;

use App\Enums\Currency;
use App\Enums\InstallmentState;
use App\Enums\PaymentMethod;
use App\Models\Concerns\Auditable;
use App\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Installment extends Model
{
    use Auditable;

    protected $fillable = [
        'enrollment_id', 'sequence', 'amount_minor', 'currency', 'due_date', 'paid_at', 'payment_method',
        'receipt_no', 'fx_rate_to_ils', 'received_by', 'reminded_at',
    ];

    protected function casts(): array
    {
        return [
            'currency' => Currency::class,
            'payment_method' => PaymentMethod::class,
            'due_date' => 'date:Y-m-d',
            'paid_at' => 'datetime',
            'reminded_at' => 'datetime',
            'amount_minor' => 'integer',
            'sequence' => 'integer',
            'fx_rate_to_ils' => 'float',
        ];
    }

    /** @return BelongsTo<Enrollment, $this> */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class)->withTrashed();
    }

    public function isPaid(): bool
    {
        return $this->paid_at !== null;
    }

    /** Derived state relative to today in Asia/Gaza. */
    public function state(?string $today = null): InstallmentState
    {
        if ($this->isPaid()) {
            return InstallmentState::Paid;
        }
        $today ??= Clock::today();
        $due = $this->due_date->toDateString();
        if ($due < $today) {
            return InstallmentState::Overdue;
        }
        $soon = CarbonImmutable::parse($today)->addDays((int) config('academia.reminder_days'))->toDateString();

        return $due <= $soon ? InstallmentState::DueSoon : InstallmentState::Upcoming;
    }

    /** @param Builder<Installment> $query */
    public function scopeUnpaid(Builder $query): Builder
    {
        return $query->whereNull('paid_at');
    }

    /** Unpaid and (overdue or due within N days). @param Builder<Installment> $query */
    public function scopeNeedsReminder(Builder $query, ?string $today = null): Builder
    {
        $today ??= Clock::today();
        $until = CarbonImmutable::parse($today)->addDays((int) config('academia.reminder_days'))->toDateString();

        return $query->whereNull('paid_at')->whereDate('due_date', '<=', $until)
            ->whereHas('enrollment', fn (Builder $q) => $q->whereIn('status', ['active', 'completed', 'pending']));
    }

    /** @param Builder<Installment> $query */
    public function scopeOverdue(Builder $query, ?string $today = null): Builder
    {
        return $query->whereNull('paid_at')->whereDate('due_date', '<', $today ?? Clock::today())
            ->whereHas('enrollment', fn (Builder $q) => $q->whereIn('status', ['active', 'completed', 'pending']));
    }

    public function formattedAmount(): string
    {
        return $this->currency->format($this->amount_minor);
    }
}
