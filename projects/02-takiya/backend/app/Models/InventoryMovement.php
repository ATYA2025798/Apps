<?php

namespace App\Models;

use App\Enums\MovementSource;
use App\Enums\MovementType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Append-only ledger row. Item quantity is changed only through RecordInventoryMovement. */
class InventoryMovement extends Model
{
    protected $fillable = ['item_id', 'type', 'source', 'quantity', 'unit_cost_minor', 'batch_id', 'donation_id', 'user_id', 'note', 'occurred_at'];

    protected function casts(): array
    {
        return [
            'type' => MovementType::class,
            'source' => MovementSource::class,
            'quantity' => 'decimal:3',
            'unit_cost_minor' => 'integer',
            'occurred_at' => 'datetime',
        ];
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

    /** @return BelongsTo<Donation, $this> */
    public function donation(): BelongsTo
    {
        return $this->belongsTo(Donation::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
