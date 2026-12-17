<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Warranty extends Model
{
    protected $fillable = ['ticket_id', 'device_id', 'days', 'covers', 'starts_at', 'ends_at'];

    protected function casts(): array
    {
        return ['days' => 'integer', 'starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    /** @return BelongsTo<Ticket, $this> */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    /** @return BelongsTo<Device, $this> */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class)->withTrashed();
    }

    public function isActive(): bool
    {
        return $this->ends_at->isFuture();
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('ends_at', '>', now());
    }
}
