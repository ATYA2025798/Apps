<?php

namespace App\Models;

use App\Enums\ReadingFlag;
use App\Enums\ReadingSource;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class MeterReading extends Model
{
    use Auditable;

    protected $fillable = ['meter_id', 'subscriber_id', 'value', 'consumption', 'photo_path', 'read_at', 'collector_id', 'lat', 'lng',
        'flag', 'source', 'client_uuid', 'reviewed_at', 'reviewed_by', 'notes'];

    protected function casts(): array
    {
        return [
            'value' => 'integer',
            'consumption' => 'integer',
            'read_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'flag' => ReadingFlag::class,
            'source' => ReadingSource::class,
            'lat' => 'float',
            'lng' => 'float',
        ];
    }

    /** @return BelongsTo<Meter, $this> */
    public function meter(): BelongsTo
    {
        return $this->belongsTo(Meter::class);
    }

    /** @return BelongsTo<Subscriber, $this> */
    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(Subscriber::class);
    }

    /** @return BelongsTo<User, $this> */
    public function collector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collector_id');
    }

    public function isAnomaly(): bool
    {
        return in_array($this->flag, [ReadingFlag::AnomalyHigh, ReadingFlag::AnomalyZero], true);
    }

    public function needsPhoto(): bool
    {
        return $this->source === ReadingSource::App && $this->photo_path === null;
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }

    public function scopeNeedsReview(Builder $q): Builder
    {
        return $q->whereIn('flag', [ReadingFlag::AnomalyHigh->value, ReadingFlag::AnomalyZero->value])->whereNull('reviewed_at');
    }
}
