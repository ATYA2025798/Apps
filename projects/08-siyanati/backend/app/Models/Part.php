<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\PartFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Spare part in stock. Prices in agorot. */
class Part extends Model
{
    /** @use HasFactory<PartFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['name', 'sku', 'compatible_models', 'cost_price', 'sell_price', 'currency', 'quantity', 'min_quantity'];

    protected function casts(): array
    {
        return [
            'compatible_models' => 'array',
            'cost_price' => 'integer',
            'sell_price' => 'integer',
            'quantity' => 'integer',
            'min_quantity' => 'integer',
        ];
    }

    /** @return HasMany<TicketPart, $this> */
    public function usages(): HasMany
    {
        return $this->hasMany(TicketPart::class);
    }

    public function isLow(): bool
    {
        return $this->quantity <= $this->min_quantity;
    }

    public function scopeLowStock(Builder $q): Builder
    {
        return $q->whereColumn('quantity', '<=', 'min_quantity');
    }

    /** Name / SKU / compatible model search (used by the app's part picker). */
    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $q;
        }
        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';

        return $q->where(fn (Builder $w) => $w->where('name', 'like', $like)->orWhere('sku', 'like', $like)->orWhere('compatible_models', 'like', $like));
    }
}
