<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Meter extends Model
{
    use Auditable;

    protected $fillable = ['subscriber_id', 'serial', 'start_reading', 'digits', 'installed_at', 'removed_at'];

    protected function casts(): array
    {
        return ['installed_at' => 'date', 'removed_at' => 'date', 'start_reading' => 'integer', 'digits' => 'integer'];
    }

    /** @return BelongsTo<Subscriber, $this> */
    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(Subscriber::class);
    }

    /** @return HasMany<MeterReading, $this> */
    public function readings(): HasMany
    {
        return $this->hasMany(MeterReading::class);
    }

    /** Last recorded value on this meter (or its start reading). */
    public function lastValue(): int
    {
        $last = $this->readings()->orderByDesc('read_at')->orderByDesc('id')->value('value');

        return $last === null ? (int) $this->start_reading : (int) $last;
    }
}
