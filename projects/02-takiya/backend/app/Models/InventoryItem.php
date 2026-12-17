<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Support\Qty;
use Database\Factories\InventoryItemFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class InventoryItem extends Model
{
    /** @use HasFactory<InventoryItemFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['name', 'unit', 'quantity', 'alert_threshold'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:3', 'alert_threshold' => 'decimal:3'];
    }

    /** @return HasMany<InventoryMovement, $this> */
    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class, 'item_id');
    }

    public function isLow(): bool
    {
        return Qty::toMilli($this->quantity) <= Qty::toMilli($this->alert_threshold);
    }

    /** @param Builder<InventoryItem> $q */
    public function scopeLow(Builder $q): void
    {
        $q->whereColumn('quantity', '<=', 'alert_threshold');
    }
}
