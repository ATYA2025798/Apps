<?php

namespace App\Models;

use App\Enums\MovementType;
use App\Models\Concerns\BelongsToPharmacy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Append-only ledger of every stock change; the batch quantity is its running sum. */
class StockMovement extends Model
{
    use BelongsToPharmacy;

    protected $fillable = ['pharmacy_id', 'batch_id', 'type', 'quantity', 'reason', 'user_id', 'source_type', 'source_id', 'client_uuid'];

    protected function casts(): array
    {
        return ['type' => MovementType::class, 'quantity' => 'integer'];
    }

    /** @return BelongsTo<Batch, $this> */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return MorphTo<Model, $this> */
    public function source(): MorphTo
    {
        return $this->morphTo();
    }
}
