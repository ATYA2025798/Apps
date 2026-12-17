<?php

namespace App\Models;

use App\Enums\Currency;
use App\Enums\PaymentMethod;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Payment extends Model
{
    use Auditable, SoftDeletes;

    protected $fillable = ['subscription_id', 'amount_minor', 'currency', 'rate_to_ils', 'amount_ils_minor', 'method',
        'paid_at', 'receipt_no', 'received_by', 'notes'];

    protected function casts(): array
    {
        return ['currency' => Currency::class, 'method' => PaymentMethod::class, 'paid_at' => 'datetime',
            'amount_minor' => 'integer', 'amount_ils_minor' => 'integer', 'rate_to_ils' => 'string'];
    }

    /** @return BelongsTo<Subscription, $this> */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
