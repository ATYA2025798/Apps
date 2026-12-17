<?php

namespace App\Models;

use App\Enums\Currency;
use App\Enums\Frequency;
use App\Enums\SponsorshipStatus;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Sponsorship extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['orphan_id', 'sponsor_id', 'amount_minor', 'currency', 'frequency', 'start_date', 'end_date', 'status', 'share_percent'];

    protected function casts(): array
    {
        return [
            'amount_minor' => 'integer',
            'currency' => Currency::class,
            'frequency' => Frequency::class,
            'start_date' => 'date',
            'end_date' => 'date',
            'status' => SponsorshipStatus::class,
            'share_percent' => 'integer',
        ];
    }

    /** @return BelongsTo<Orphan, $this> */
    public function orphan(): BelongsTo
    {
        return $this->belongsTo(Orphan::class);
    }

    /** @return BelongsTo<Sponsor, $this> */
    public function sponsor(): BelongsTo
    {
        return $this->belongsTo(Sponsor::class);
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** @return HasMany<Delivery, $this> */
    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class);
    }

    public function isShared(): bool
    {
        return $this->share_percent < 100;
    }

    public function formattedAmount(): string
    {
        return $this->currency->format($this->amount_minor);
    }
}
