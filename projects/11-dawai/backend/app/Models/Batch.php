<?php

namespace App\Models;

use App\Enums\ExpiryBand;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToPharmacy;
use App\Support\Clock;
use Database\Factories\BatchFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * One lot (تشغيلة) of a medicine in one pharmacy. quantity = packs on hand; reserved_qty = packs held for an
 * accepted exchange transfer. Sellable = quantity - reserved_qty, and only while not expired.
 */
class Batch extends Model
{
    /** @use HasFactory<BatchFactory> */
    use Auditable, BelongsToPharmacy, HasFactory, SoftDeletes;

    protected $fillable = ['pharmacy_id', 'medicine_id', 'batch_no', 'expiry_date', 'quantity', 'reserved_qty',
        'purchase_price_minor', 'sale_price_minor', 'supplier', 'client_uuid'];

    protected function casts(): array
    {
        return [
            'expiry_date' => 'date',
            'quantity' => 'integer',
            'reserved_qty' => 'integer',
            'purchase_price_minor' => 'integer',
            'sale_price_minor' => 'integer',
        ];
    }

    /** @return BelongsTo<Medicine, $this> */
    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }

    /** @return HasMany<StockMovement, $this> */
    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function available(): int
    {
        return max(0, $this->quantity - $this->reserved_qty);
    }

    public function isExpired(): bool
    {
        return $this->expiry_date->lt(Clock::today());
    }

    public function band(): ExpiryBand
    {
        return ExpiryBand::forDate($this->expiry_date);
    }

    /** Not expired (expiry date today or later). */
    public function scopeUnexpired(Builder $q): Builder
    {
        return $q->whereDate('expiry_date', '>=', Clock::today()->toDateString());
    }

    /** Sellable stock in FEFO order (first-expiry-first-out). */
    public function scopeFefo(Builder $q): Builder
    {
        return $q->unexpired()->whereColumn('quantity', '>', 'reserved_qty')->orderBy('expiry_date')->orderBy('id');
    }

    public function scopeExpiringWithin(Builder $q, int $days): Builder
    {
        return $q->unexpired()->whereDate('expiry_date', '<=', Clock::today()->addDays($days)->toDateString())->where('quantity', '>', 0);
    }
}
