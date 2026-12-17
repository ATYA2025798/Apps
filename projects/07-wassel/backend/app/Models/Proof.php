<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Proof of delivery: photo + recipient name (+ optional signature image). */
class Proof extends Model
{
    protected $fillable = ['order_id', 'photo_path', 'recipient_name', 'signature_path'];

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
