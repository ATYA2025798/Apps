<?php

namespace App\Models;

use App\Enums\Currency;
use App\Enums\PaymentMethod;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Payment extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = [
        'receipt_number', 'sponsorship_id', 'amount_minor', 'currency', 'exchange_rate', 'amount_ils_minor',
        'period_month', 'paid_at', 'method', 'reference', 'recorded_by', 'receipt_path', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount_minor' => 'integer',
            'amount_ils_minor' => 'integer',
            'currency' => Currency::class,
            'exchange_rate' => 'decimal:6',
            'paid_at' => 'date',
            'method' => PaymentMethod::class,
        ];
    }

    /** @return BelongsTo<Sponsorship, $this> */
    public function sponsorship(): BelongsTo
    {
        return $this->belongsTo(Sponsorship::class);
    }

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /** @return HasMany<Delivery, $this> */
    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class);
    }

    public function formattedAmount(): string
    {
        return $this->currency->format($this->amount_minor);
    }

    public function formattedIls(): string
    {
        return Currency::ILS->format($this->amount_ils_minor);
    }
}
