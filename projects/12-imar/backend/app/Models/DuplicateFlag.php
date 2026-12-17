<?php

namespace App\Models;

use App\Enums\DuplicateReason;
use App\Enums\DuplicateStatus;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Two housing units that may be the same home (unit_a_id < unit_b_id). */
class DuplicateFlag extends Model
{
    use Auditable;

    protected $fillable = ['unit_a_id', 'unit_b_id', 'reason', 'distance_m', 'status', 'resolved_by', 'resolved_at', 'resolution_note'];

    protected function casts(): array
    {
        return [
            'reason' => DuplicateReason::class,
            'status' => DuplicateStatus::class,
            'distance_m' => 'float',
            'resolved_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<HousingUnit, $this> */
    public function unitA(): BelongsTo
    {
        return $this->belongsTo(HousingUnit::class, 'unit_a_id')->withTrashed();
    }

    /** @return BelongsTo<HousingUnit, $this> */
    public function unitB(): BelongsTo
    {
        return $this->belongsTo(HousingUnit::class, 'unit_b_id')->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', DuplicateStatus::Open->value);
    }

    public function scopeInvolving(Builder $query, int $unitId): Builder
    {
        return $query->where(fn ($q) => $q->where('unit_a_id', $unitId)->orWhere('unit_b_id', $unitId));
    }

    public function otherUnitId(int $unitId): int
    {
        return $this->unit_a_id === $unitId ? $this->unit_b_id : $this->unit_a_id;
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }
        if (! $user->isReviewer()) {
            return $query->whereRaw('1 = 0');
        }
        $inMyAreas = fn ($u) => $u->withTrashed()->whereHas('building', fn ($b) => $b->whereIn('area_id', $user->areaIds()));

        return $query->where(fn ($q) => $q->whereHas('unitA', $inMyAreas)->orWhereHas('unitB', $inMyAreas));
    }
}
