<?php

namespace App\Models;

use App\Enums\AssessmentStatus;
use App\Enums\DamageLevel;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A field damage assessment of one housing unit (versioned when returned by a reviewer). */
class Assessment extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['client_uuid', 'housing_unit_id', 'engineer_id', 'damage_level', 'habitable', 'occupied', 'damage_items', 'notes',
        'gps_lat', 'gps_lng', 'gps_accuracy', 'captured_at', 'status', 'review_note', 'reviewed_by', 'reviewed_at', 'submitted_at',
        'version', 'estimated_cost', 'currency'];

    protected function casts(): array
    {
        return [
            'damage_level' => DamageLevel::class,
            'status' => AssessmentStatus::class,
            'habitable' => 'boolean',
            'occupied' => 'boolean',
            'damage_items' => 'array',
            'gps_lat' => 'float',
            'gps_lng' => 'float',
            'gps_accuracy' => 'float',
            'captured_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'submitted_at' => 'datetime',
            'version' => 'integer',
            'estimated_cost' => 'integer',
        ];
    }

    /** Safety priority: the home is not fit to live in, yet a family lives there. */
    public function isUnsafeOccupied(): bool
    {
        return $this->status !== AssessmentStatus::Rejected && ! $this->habitable && $this->occupied;
    }

    /** @return BelongsTo<HousingUnit, $this> */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(HousingUnit::class, 'housing_unit_id');
    }

    /** @return BelongsTo<User, $this> */
    public function engineer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'engineer_id');
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /** @return HasMany<AssessmentItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(AssessmentItem::class);
    }

    /** @return HasMany<AssessmentPhoto, $this> */
    public function photos(): HasMany
    {
        return $this->hasMany(AssessmentPhoto::class);
    }

    /** @return HasMany<AssessmentVersion, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(AssessmentVersion::class)->orderBy('version');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match (true) {
            $user->isAdmin() => $query->whereHas('unit'), // not the homes archived by a merge
            $user->isPartner() => $query->whereHas('unit.case', fn ($c) => $c->where('partner_id', $user->partner_id)),
            $user->isEngineer() && ! $user->isReviewer() => $query->where('engineer_id', $user->id)
                ->whereHas('unit.building', fn ($b) => $b->whereIn('area_id', $user->areaIds())),
            default => $query->whereHas('unit.building', fn ($b) => $b->whereIn('area_id', $user->areaIds())),
        };
    }

    /** Field data a version snapshot keeps. */
    public function snapshot(): array
    {
        return [
            'damage_level' => $this->damage_level->value,
            'habitable' => $this->habitable,
            'occupied' => $this->occupied,
            'damage_items' => $this->damage_items,
            'notes' => $this->notes,
            'gps' => [$this->gps_lat, $this->gps_lng, $this->gps_accuracy],
            'captured_at' => $this->captured_at?->toIso8601String(),
            'estimated_cost' => $this->estimated_cost,
            'items' => $this->items()->with('boqItem:id,code')->get()
                ->map(fn (AssessmentItem $i) => ['code' => $i->boqItem->code, 'quantity' => $i->quantity, 'unit_price' => $i->unit_price, 'total' => $i->total])->all(),
            'photos' => $this->photos()->pluck('client_uuid')->all(),
        ];
    }
}
