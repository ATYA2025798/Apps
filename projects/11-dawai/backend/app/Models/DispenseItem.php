<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DispenseItem extends Model
{
    protected $fillable = ['dispense_id', 'medicine_id', 'batch_id', 'quantity', 'unit_price_minor', 'line_total_minor'];

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'unit_price_minor' => 'integer', 'line_total_minor' => 'integer'];
    }

    /** @return BelongsTo<Dispense, $this> */
    public function dispense(): BelongsTo
    {
        return $this->belongsTo(Dispense::class);
    }

    /** @return BelongsTo<Medicine, $this> */
    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class)->withTrashed();
    }

    /** @return BelongsTo<Batch, $this> */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class)->withTrashed();
    }
}
