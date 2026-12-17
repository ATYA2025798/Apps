<?php

namespace App\Models;

use App\Casts\DateString;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionFreeze extends Model
{
    use Auditable;

    protected $fillable = ['subscription_id', 'from_date', 'to_date', 'days', 'reason', 'created_by'];

    protected $touches = ['subscription'];

    protected function casts(): array
    {
        return ['from_date' => DateString::class, 'to_date' => DateString::class, 'days' => 'integer'];
    }

    /** @return BelongsTo<Subscription, $this> */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
