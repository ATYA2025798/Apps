<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Operating hours of a power source. days: ISO weekday numbers (6 = Saturday … 5 = Friday, 0 = Sunday per Carbon dayOfWeek). */
class Schedule extends Model
{
    use Auditable;

    protected $fillable = ['power_source_id', 'days', 'starts_at', 'ends_at', 'is_active'];

    protected function casts(): array
    {
        return ['days' => 'array', 'is_active' => 'boolean'];
    }

    /** @return BelongsTo<PowerSource, $this> */
    public function powerSource(): BelongsTo
    {
        return $this->belongsTo(PowerSource::class);
    }
}
