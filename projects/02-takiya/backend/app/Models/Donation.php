<?php

namespace App\Models;

use App\Enums\Currency;
use App\Enums\DonationType;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Donation extends Model
{
    use Auditable, SoftDeletes;

    protected $fillable = ['donor_id', 'type', 'amount_minor', 'currency', 'rate_to_ils', 'amount_ils_minor', 'item_id', 'quantity', 'batch_id', 'received_at', 'note'];

    protected function casts(): array
    {
        return [
            'type' => DonationType::class,
            'currency' => Currency::class,
            'amount_minor' => 'integer',
            'amount_ils_minor' => 'integer',
            'quantity' => 'decimal:3',
            'received_at' => 'date',
        ];
    }

    /** @return BelongsTo<Donor, $this> */
    public function donor(): BelongsTo
    {
        return $this->belongsTo(Donor::class)->withTrashed();
    }

    /** @return BelongsTo<InventoryItem, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'item_id')->withTrashed();
    }

    /** @return BelongsTo<CookingBatch, $this> */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(CookingBatch::class, 'batch_id');
    }

    /** @return HasOne<InventoryMovement, $this> */
    public function movement(): HasOne
    {
        return $this->hasOne(InventoryMovement::class);
    }
}
