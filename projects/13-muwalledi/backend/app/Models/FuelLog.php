<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FuelLog extends Model
{
    use Auditable;

    protected $fillable = ['power_source_id', 'liters', 'price_per_liter_minor', 'total_minor', 'logged_on', 'run_hours', 'kwh_produced',
        'notes', 'created_by'];

    protected function casts(): array
    {
        return ['logged_on' => 'date', 'liters' => 'integer', 'price_per_liter_minor' => 'integer', 'total_minor' => 'integer',
            'kwh_produced' => 'integer', 'run_hours' => 'float'];
    }

    protected static function booted(): void
    {
        static::saving(function (FuelLog $log) {
            $log->total_minor = (int) $log->liters * (int) $log->price_per_liter_minor;
            $log->created_by ??= auth()->id();
        });
    }

    /** @return BelongsTo<PowerSource, $this> */
    public function powerSource(): BelongsTo
    {
        return $this->belongsTo(PowerSource::class);
    }
}
