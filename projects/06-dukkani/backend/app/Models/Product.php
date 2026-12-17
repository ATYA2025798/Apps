<?php

namespace App\Models;

use App\Enums\Unit;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use Auditable, BelongsToShop, HasFactory, SoftDeletes;

    protected $fillable = ['shop_id', 'category_id', 'name', 'barcode', 'unit', 'sold_by_weight', 'cost_minor',
        'price_minor', 'stock_milli', 'low_stock_milli', 'image_path', 'is_active'];

    protected function casts(): array
    {
        return [
            'unit' => Unit::class,
            'sold_by_weight' => 'boolean',
            'is_active' => 'boolean',
            'cost_minor' => 'integer',
            'price_minor' => 'integer',
            'stock_milli' => 'integer',
            'low_stock_milli' => 'integer',
        ];
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return HasMany<StockMovement, $this> */
    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /** At or below its alert threshold (threshold 0 = alert only when out of stock). */
    public function scopeLowStock(Builder $q): Builder
    {
        return $q->where('is_active', true)->whereColumn('stock_milli', '<=', 'low_stock_milli');
    }

    public function isLow(): bool
    {
        return $this->stock_milli <= $this->low_stock_milli;
    }

    public function marginMinor(): int
    {
        return $this->price_minor - $this->cost_minor;
    }
}
