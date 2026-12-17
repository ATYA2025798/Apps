<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Area extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['governorate', 'name', 'code', 'center_lat', 'center_lng', 'polygon'];

    protected function casts(): array
    {
        return ['center_lat' => 'float', 'center_lng' => 'float', 'polygon' => 'array'];
    }

    public function label(): string
    {
        return $this->governorate.' — '.$this->name;
    }

    /** @return HasMany<Building, $this> */
    public function buildings(): HasMany
    {
        return $this->hasMany(Building::class);
    }

    /** Assigned engineers and reviewers. @return BelongsToMany<User, $this> */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match (true) {
            $user->isAdmin() => $query,
            $user->isPartner() => $query->whereHas('buildings.units.case', fn ($c) => $c->where('partner_id', $user->partner_id)),
            default => $query->whereIn('areas.id', $user->areaIds()),
        };
    }
}
