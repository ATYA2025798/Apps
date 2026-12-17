<?php

namespace App\Models;

use App\Enums\StockReason;
use App\Models\Concerns\BelongsToShop;
use App\Models\Concerns\Immutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    use BelongsToShop, Immutable;

    protected $fillable = ['shop_id', 'product_id', 'qty_milli', 'reason', 'sale_id', 'purchase_id', 'user_id', 'note'];

    protected function casts(): array
    {
        return ['reason' => StockReason::class, 'qty_milli' => 'integer'];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
