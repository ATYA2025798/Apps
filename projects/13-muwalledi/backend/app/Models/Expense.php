<?php

namespace App\Models;

use App\Enums\ExpenseCategory;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** power_source_id null = shared expense (split across sources by billed kWh in reports). */
class Expense extends Model
{
    use Auditable;

    protected $fillable = ['power_source_id', 'category', 'amount_minor', 'spent_on', 'description', 'created_by'];

    protected function casts(): array
    {
        return ['category' => ExpenseCategory::class, 'spent_on' => 'date', 'amount_minor' => 'integer'];
    }

    protected static function booted(): void
    {
        static::creating(fn (Expense $e) => $e->created_by ??= auth()->id());
    }

    /** @return BelongsTo<PowerSource, $this> */
    public function powerSource(): BelongsTo
    {
        return $this->belongsTo(PowerSource::class);
    }
}
