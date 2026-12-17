<?php

namespace App\Models;

use App\Enums\FailureReason;
use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Append-only history of an order: every status change with who, where and when. */
class OrderEvent extends Model
{
    protected $fillable = ['order_id', 'client_uuid', 'status', 'from_status', 'actor_id', 'driver_id', 'lat', 'lng', 'reason', 'note', 'photo_path', 'happened_at'];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'from_status' => OrderStatus::class,
            'reason' => FailureReason::class,
            'lat' => 'float',
            'lng' => 'float',
            'happened_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /** @return BelongsTo<Driver, $this> */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class)->withTrashed();
    }
}
