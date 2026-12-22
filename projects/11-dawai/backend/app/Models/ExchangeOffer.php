<?php

namespace App\Models;

use App\Enums\OfferReason;
use App\Enums\OfferStatus;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToPharmacy;
use App\Support\Clock;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExchangeOffer extends Model
{
    use Auditable, BelongsToPharmacy, SoftDeletes;

    protected $fillable = ['pharmacy_id', 'batch_id', 'quantity', 'price_minor', 'reason', 'expires_on', 'status', 'note'];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'price_minor' => 'integer',
            'reason' => OfferReason::class,
            'status' => OfferStatus::class,
            'expires_on' => 'date',
        ];
    }

    /** Open offers still visible on the exchange board. */
    public function scopeOpenOnBoard(Builder $q): Builder
    {
        return $q->where('status', OfferStatus::Open->value)
            ->where('quantity', '>', 0)
            ->whereDate('expires_on', '>=', Clock::today()->toDateString());
    }

    /** @return BelongsTo<Batch, $this> */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class)->withTrashed();
    }

    /** @return HasMany<TransferRequest, $this> */
    public function requests(): HasMany
    {
        return $this->hasMany(TransferRequest::class, 'offer_id');
    }
}
