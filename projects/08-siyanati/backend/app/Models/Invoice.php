<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** One invoice per ticket. Paid in full ⇔ remaining = 0 and paid_at set (required before hand-over, spec §3). */
class Invoice extends Model
{
    use Auditable, SoftDeletes;

    protected $fillable = ['ticket_id', 'labor', 'parts_total', 'discount', 'total', 'deposit', 'amount_paid', 'remaining', 'currency', 'payment_method', 'paid_at', 'issued_by'];

    protected function casts(): array
    {
        return [
            'labor' => 'integer', 'parts_total' => 'integer', 'discount' => 'integer', 'total' => 'integer',
            'deposit' => 'integer', 'amount_paid' => 'integer', 'remaining' => 'integer',
            'payment_method' => PaymentMethod::class,
            'paid_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Ticket, $this> */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function isPaid(): bool
    {
        return $this->paid_at !== null && $this->remaining === 0;
    }

    /** Money actually received for this job (deposit + payment at hand-over). */
    public function collected(): int
    {
        return min($this->total, $this->deposit + $this->amount_paid);
    }

    public function scopePaid(Builder $q): Builder
    {
        return $q->whereNotNull('paid_at')->where('remaining', 0);
    }
}
