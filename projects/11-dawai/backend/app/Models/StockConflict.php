<?php

namespace App\Models;

use App\Enums\ConflictKind;
use App\Models\Concerns\BelongsToPharmacy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Raised when an offline dispense could not be fully honoured (over-sell clipped to zero, or an expired batch). */
class StockConflict extends Model
{
    use BelongsToPharmacy;

    protected $fillable = ['pharmacy_id', 'dispense_id', 'medicine_id', 'batch_id', 'kind', 'requested_qty', 'fulfilled_qty', 'note', 'resolved_at', 'resolved_by'];

    protected function casts(): array
    {
        return ['kind' => ConflictKind::class, 'resolved_at' => 'datetime', 'requested_qty' => 'integer', 'fulfilled_qty' => 'integer'];
    }

    public function scopeOpen(Builder $q): Builder
    {
        return $q->whereNull('resolved_at');
    }

    public function shortfall(): int
    {
        return max(0, $this->requested_qty - $this->fulfilled_qty);
    }

    /** @return BelongsTo<Dispense, $this> */
    public function dispense(): BelongsTo
    {
        return $this->belongsTo(Dispense::class);
    }

    /** @return BelongsTo<Medicine, $this> */
    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class)->withTrashed();
    }

    /** @return BelongsTo<Batch, $this> */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
