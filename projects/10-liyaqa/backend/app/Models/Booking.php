<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    use Auditable;

    protected $fillable = ['class_session_id', 'member_id', 'subscription_id', 'status', 'credit_refunded', 'client_uuid',
        'cancelled_at', 'marked_by'];

    protected function casts(): array
    {
        return ['status' => BookingStatus::class, 'credit_refunded' => 'boolean', 'cancelled_at' => 'datetime', 'push_reminded_for' => 'datetime'];
    }

    /** @return BelongsTo<ClassSession, $this> */
    public function session(): BelongsTo
    {
        return $this->belongsTo(ClassSession::class, 'class_session_id');
    }

    /** @return BelongsTo<Member, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class)->withTrashed();
    }

    /** @return BelongsTo<Subscription, $this> */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class)->withTrashed();
    }
}
