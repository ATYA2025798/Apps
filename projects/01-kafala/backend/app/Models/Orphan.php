<?php

namespace App\Models;

use App\Enums\Gender;
use App\Enums\OrphanStatus;
use App\Enums\ParentStatus;
use App\Enums\PrivacyLevel;
use App\Enums\SponsorshipStatus;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Orphan extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = [
        'code', 'full_name', 'display_name', 'birth_date', 'gender', 'guardian_id', 'agent_id',
        'father_status', 'mother_status', 'education_stage', 'health_summary', 'photo_path',
        'privacy_level', 'status', 'documents_reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'gender' => Gender::class,
            'father_status' => ParentStatus::class,
            'mother_status' => ParentStatus::class,
            'privacy_level' => PrivacyLevel::class,
            'status' => OrphanStatus::class,
            'documents_reviewed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Orphan $orphan) {
            if (! $orphan->code) {
                $orphan->code = 'KF-'.strtoupper(Str::random(6));
            }
        });
    }

    /** @return BelongsTo<Guardian, $this> */
    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class);
    }

    /** @return BelongsTo<User, $this> */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    /** @return HasMany<OrphanDocument, $this> */
    public function documents(): HasMany
    {
        return $this->hasMany(OrphanDocument::class);
    }

    /** @return HasMany<Sponsorship, $this> */
    public function sponsorships(): HasMany
    {
        return $this->hasMany(Sponsorship::class);
    }

    /** @return HasMany<Sponsorship, $this> */
    public function activeSponsorships(): HasMany
    {
        return $this->sponsorships()->where('status', SponsorshipStatus::Active->value);
    }

    /** @return HasMany<OrphanUpdate, $this> */
    public function updates(): HasMany
    {
        return $this->hasMany(OrphanUpdate::class);
    }

    /** @return HasMany<QuarterlyReport, $this> */
    public function quarterlyReports(): HasMany
    {
        return $this->hasMany(QuarterlyReport::class);
    }

    /** @param Builder<Orphan> $query */
    public function scopeAssignedTo(Builder $query, User $agent): void
    {
        $query->where('agent_id', $agent->id);
    }

    public function age(): int
    {
        return (int) $this->birth_date->diffInYears(now());
    }

    /** Remaining percentage available for new (shared) sponsorships. */
    public function availableSharePercent(?int $exceptSponsorshipId = null): int
    {
        $used = (int) $this->sponsorships()
            ->whereIn('status', [SponsorshipStatus::Active->value, SponsorshipStatus::Paused->value])
            ->when($exceptSponsorshipId, fn ($q) => $q->whereKeyNot($exceptSponsorshipId))
            ->sum('share_percent');

        return max(0, 100 - $used);
    }
}
