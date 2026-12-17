<?php

namespace App\Models;

use App\Models\Concerns\BelongsToShop;
use App\Models\Concerns\Immutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A supplier invoice. Recorded once (stock + average cost already applied); corrected by a stock adjustment. */
class Purchase extends Model
{
    use BelongsToShop, Immutable;

    protected $fillable = ['shop_id', 'supplier_id', 'user_id', 'reference', 'purchased_on', 'total_minor', 'note'];

    protected function casts(): array
    {
        return ['purchased_on' => 'date', 'total_minor' => 'integer'];
    }

    /** @return list<string> */
    public function mutableColumns(): array
    {
        return ['total_minor', 'note', 'reference'];
    }

    /** @return BelongsTo<Supplier, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<PurchaseItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }
}
