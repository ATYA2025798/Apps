<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaleItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['sale_id', 'product_id', 'name', 'qty_milli', 'unit_price_minor', 'unit_cost_minor',
        'line_total_minor', 'line_cost_minor'];

    protected function casts(): array
    {
        return [
            'qty_milli' => 'integer',
            'unit_price_minor' => 'integer',
            'unit_cost_minor' => 'integer',
            'line_total_minor' => 'integer',
            'line_cost_minor' => 'integer',
        ];
    }

    /** @return BelongsTo<Sale, $this> */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }
}
