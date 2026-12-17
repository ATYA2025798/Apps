<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Support\OwnerId;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;

/** A flat / floor inside a building — the level a case is opened at. */
class HousingUnit extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['client_uuid', 'building_id', 'floor', 'unit_number', 'area_m2', 'rooms', 'owner_name', 'owner_national_id',
        'owner_phone', 'household_size', 'vulnerabilities', 'merged_into_id'];

    protected $hidden = ['owner_national_id', 'owner_id_hash'];

    protected static function booted(): void
    {
        // The matching hash always follows the (encrypted) ID.
        static::saving(function (HousingUnit $unit) {
            if ($unit->isDirty('owner_national_id')) {
                $unit->owner_id_hash = OwnerId::hash($unit->owner_national_id);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'floor' => 'integer',
            'area_m2' => 'float',
            'rooms' => 'integer',
            'household_size' => 'integer',
            'owner_national_id' => 'encrypted',
            'vulnerabilities' => 'array',
        ];
    }

    /** Never write the plain ID into the audit log. */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['building_id', 'floor', 'unit_number', 'area_m2', 'rooms', 'owner_name', 'household_size', 'merged_into_id'])
            ->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function label(): string
    {
        return ($this->building?->code ?? '#'.$this->building_id).' / '.__('imar.unit_short', ['floor' => $this->floor, 'number' => $this->unit_number]);
    }

    /** @return BelongsTo<Building, $this> */
    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class);
    }

    /** @return HasMany<Assessment, $this> */
    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class);
    }

    /** @return HasOne<Assessment, $this> */
    public function latestAssessment(): HasOne
    {
        return $this->hasOne(Assessment::class)->latestOfMany();
    }

    /** @return HasOne<CaseFile, $this> */
    public function case(): HasOne
    {
        return $this->hasOne(CaseFile::class);
    }

    /** Duplicate flags on either side. */
    public function openDuplicateFlags(): Builder
    {
        return DuplicateFlag::query()->open()->involving($this->id);
    }

    public function hasOpenDuplicateFlag(): bool
    {
        return $this->openDuplicateFlags()->exists();
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match (true) {
            $user->isAdmin() => $query,
            $user->isPartner() => $query->whereHas('case', fn ($c) => $c->where('partner_id', $user->partner_id)),
            default => $query->whereHas('building', fn ($b) => $b->whereIn('area_id', $user->areaIds())),
        };
    }
}
