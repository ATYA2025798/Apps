<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A collector's daily cash settlement: difference = handed_over − collected_cash (negative = shortage). */
class CollectionSession extends Model
{
    use Auditable;

    protected $fillable = ['collector_id', 'day', 'payments_count', 'collected_cash_minor', 'handed_over_minor', 'difference_minor',
        'closed_at', 'confirmed_by', 'confirmed_at', 'client_uuid', 'notes'];

    protected function casts(): array
    {
        return [
            'day' => 'date',
            'closed_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'payments_count' => 'integer',
            'collected_cash_minor' => 'integer',
            'handed_over_minor' => 'integer',
            'difference_minor' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function collector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collector_id');
    }

    /** @return BelongsTo<User, $this> */
    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }
}
