<?php

namespace App\Models;

use App\Enums\Currency;
use App\Enums\LedgerType;
use App\Models\Concerns\BelongsToShop;
use App\Models\Concerns\Immutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** One line of the credit book. Append-only; a mistake is fixed by a reversing entry. */
class LedgerEntry extends Model
{
    use BelongsToShop, Immutable;

    protected $fillable = ['shop_id', 'customer_id', 'type', 'amount_minor', 'sale_id', 'reverses_id', 'user_id',
        'cash_session_id', 'currency', 'exchange_rate', 'foreign_amount_minor', 'note', 'client_uuid', 'occurred_at'];

    protected function casts(): array
    {
        return [
            'type' => LedgerType::class,
            'currency' => Currency::class,
            'amount_minor' => 'integer',
            'foreign_amount_minor' => 'integer',
            'occurred_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    /** @return BelongsTo<Sale, $this> */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<LedgerEntry, $this> */
    public function reverses(): BelongsTo
    {
        return $this->belongsTo(LedgerEntry::class, 'reverses_id');
    }

    /** @return HasOne<LedgerEntry, $this> */
    public function reversal(): HasOne
    {
        return $this->hasOne(LedgerEntry::class, 'reverses_id');
    }
}
