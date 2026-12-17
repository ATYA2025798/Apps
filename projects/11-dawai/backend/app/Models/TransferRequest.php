<?php

namespace App\Models;

use App\Enums\TransferStatus;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransferRequest extends Model
{
    use Auditable;

    protected $fillable = ['offer_id', 'from_pharmacy_id', 'to_pharmacy_id', 'received_batch_id', 'quantity', 'status',
        'requested_by', 'note', 'accepted_at', 'shipped_at', 'received_at'];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'status' => TransferStatus::class,
            'accepted_at' => 'datetime',
            'shipped_at' => 'datetime',
            'received_at' => 'datetime',
        ];
    }

    /** A transfer is visible to both pharmacies involved (and the admin). */
    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $q;
        }
        if (! $user->isStaff()) {
            return $q->whereRaw('1 = 0');
        }

        return $q->where(fn (Builder $w) => $w->where('from_pharmacy_id', $user->pharmacy_id)->orWhere('to_pharmacy_id', $user->pharmacy_id));
    }

    public function scopePending(Builder $q): Builder
    {
        return $q->whereIn('status', [TransferStatus::Requested->value, TransferStatus::Accepted->value, TransferStatus::Shipped->value]);
    }

    /** @return BelongsTo<ExchangeOffer, $this> */
    public function offer(): BelongsTo
    {
        return $this->belongsTo(ExchangeOffer::class, 'offer_id')->withTrashed();
    }

    /** @return BelongsTo<Pharmacy, $this> */
    public function fromPharmacy(): BelongsTo
    {
        return $this->belongsTo(Pharmacy::class, 'from_pharmacy_id')->withTrashed();
    }

    /** @return BelongsTo<Pharmacy, $this> */
    public function toPharmacy(): BelongsTo
    {
        return $this->belongsTo(Pharmacy::class, 'to_pharmacy_id')->withTrashed();
    }

    /** @return BelongsTo<Batch, $this> */
    public function receivedBatch(): BelongsTo
    {
        return $this->belongsTo(Batch::class, 'received_batch_id');
    }

    /** @return BelongsTo<User, $this> */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }
}
