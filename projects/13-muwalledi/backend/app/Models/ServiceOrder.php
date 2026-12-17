<?php

namespace App\Models;

use App\Enums\ServiceOrderStatus;
use App\Enums\ServiceOrderType;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceOrder extends Model
{
    use Auditable;

    protected $fillable = ['subscriber_id', 'type', 'reason', 'status', 'assigned_to', 'approved_by', 'fee_minor', 'done_at', 'done_by',
        'client_uuid', 'notes'];

    protected function casts(): array
    {
        return [
            'type' => ServiceOrderType::class,
            'status' => ServiceOrderStatus::class,
            'done_at' => 'datetime',
            'fee_minor' => 'integer',
        ];
    }

    /** @return BelongsTo<Subscriber, $this> */
    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(Subscriber::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /** @return BelongsTo<User, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function scopePending(Builder $q): Builder
    {
        return $q->where('status', ServiceOrderStatus::Pending->value);
    }
}
