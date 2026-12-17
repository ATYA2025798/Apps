<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class PublicReport extends Model
{
    use Auditable;

    protected $fillable = ['token', 'title', 'period_from', 'period_to', 'donor_id', 'is_published', 'created_by'];

    protected function casts(): array
    {
        return ['period_from' => 'date', 'period_to' => 'date', 'is_published' => 'boolean', 'views_count' => 'integer'];
    }

    protected static function booted(): void
    {
        static::creating(fn (PublicReport $r) => $r->token ??= Str::random(32));
    }

    /** @return BelongsTo<Donor, $this> */
    public function donor(): BelongsTo
    {
        return $this->belongsTo(Donor::class)->withTrashed();
    }

    /** @param Builder<PublicReport> $q */
    public function scopePublished(Builder $q): void
    {
        $q->where('is_published', true);
    }

    public function url(): string
    {
        return route('report.public', $this->token);
    }
}
