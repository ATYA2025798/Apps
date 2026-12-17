<?php

namespace App\Models;

use App\Enums\BuildingType;
use App\Enums\DamageLevel;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Building extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['client_uuid', 'code', 'area_id', 'lat', 'lng', 'landmark', 'floors_count', 'type', 'structural_damage', 'created_by'];

    protected function casts(): array
    {
        return [
            'lat' => 'float',
            'lng' => 'float',
            'floors_count' => 'integer',
            'type' => BuildingType::class,
            'structural_damage' => DamageLevel::class,
        ];
    }

    /** @return BelongsTo<Area, $this> */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    /** @return HasMany<HousingUnit, $this> */
    public function units(): HasMany
    {
        return $this->hasMany(HousingUnit::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match (true) {
            $user->isAdmin() => $query,
            $user->isPartner() => $query->whereHas('units.case', fn ($c) => $c->where('partner_id', $user->partner_id)),
            default => $query->whereIn('buildings.area_id', $user->areaIds()),
        };
    }
}
