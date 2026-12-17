<?php

namespace App\Models;

use App\Enums\QuoteStatus;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Quote extends Model
{
    use Auditable;

    protected $fillable = ['ticket_id', 'items', 'total', 'currency', 'note', 'status', 'sent_at', 'decided_at', 'decided_via', 'created_by'];

    protected function casts(): array
    {
        return [
            'items' => 'array',
            'total' => 'integer',
            'status' => QuoteStatus::class,
            'sent_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Ticket, $this> */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    /** @param list<array{description: string, qty: int, unit_price: int}> $items */
    public static function totalOf(array $items): int
    {
        return (int) array_sum(array_map(fn ($i) => max(1, (int) $i['qty']) * max(0, (int) $i['unit_price']), $items));
    }
}
