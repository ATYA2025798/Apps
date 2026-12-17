<?php

namespace App\Models;

use App\Enums\TicketStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Timeline entry. `is_public=false` notes stay internal (never on the tracking page). */
class TicketEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['ticket_id', 'from_status', 'status', 'note', 'is_public', 'user_id', 'actor', 'created_at'];

    protected function casts(): array
    {
        return [
            'from_status' => TicketStatus::class,
            'status' => TicketStatus::class,
            'is_public' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Ticket, $this> */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
