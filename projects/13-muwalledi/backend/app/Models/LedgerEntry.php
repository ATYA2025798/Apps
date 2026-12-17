<?php

namespace App\Models;

use App\Enums\LedgerType;
use App\Models\Concerns\Immutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Append-only. + = owed by the subscriber (bill, reconnect fee), − = paid / credited. */
class LedgerEntry extends Model
{
    use Immutable;

    protected $fillable = ['subscriber_id', 'type', 'amount_minor', 'reference_type', 'reference_id', 'description', 'created_by', 'occurred_at'];

    protected function casts(): array
    {
        return ['type' => LedgerType::class, 'amount_minor' => 'integer', 'occurred_at' => 'datetime'];
    }

    /** @return BelongsTo<Subscriber, $this> */
    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(Subscriber::class)->withTrashed();
    }

    /** @return MorphTo<Model, $this> */
    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
