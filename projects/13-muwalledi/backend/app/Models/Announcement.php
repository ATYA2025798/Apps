<?php

namespace App\Models;

use App\Enums\AnnouncementType;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Planned outage / fault notice. No target lines = every line. */
class Announcement extends Model
{
    use Auditable;

    protected $fillable = ['title', 'body', 'type', 'starts_at', 'ends_at', 'created_by'];

    protected function casts(): array
    {
        return ['type' => AnnouncementType::class, 'starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(fn (Announcement $a) => $a->created_by ??= auth()->id());
    }

    /** @return BelongsToMany<Line, $this> */
    public function lines(): BelongsToMany
    {
        return $this->belongsToMany(Line::class);
    }

    /** Active now (or overlapping a future window when $upcoming). */
    public function scopeActive(Builder $q, bool $upcoming = true): Builder
    {
        $now = now();

        return $q->where(fn ($w) => $w->whereNull('ends_at')->orWhere('ends_at', '>=', $now))
            ->when(! $upcoming, fn ($w) => $w->where('starts_at', '<=', $now));
    }

    public function scopeForLine(Builder $q, int $lineId): Builder
    {
        return $q->where(fn ($w) => $w->whereDoesntHave('lines')->orWhereHas('lines', fn ($l) => $l->where('lines.id', $lineId)));
    }
}
