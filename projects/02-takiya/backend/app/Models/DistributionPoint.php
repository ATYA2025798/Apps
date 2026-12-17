<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\DistributionPointFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class DistributionPoint extends Model
{
    /** @use HasFactory<DistributionPointFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['name', 'area', 'lat', 'lng', 'manager_id', 'is_active'];

    protected function casts(): array
    {
        return ['lat' => 'decimal:7', 'lng' => 'decimal:7', 'is_active' => 'boolean'];
    }

    /** @return BelongsTo<User, $this> */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    /** @return BelongsToMany<User, $this> */
    public function distributors(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    /** @return HasMany<Household, $this> */
    public function households(): HasMany
    {
        return $this->hasMany(Household::class, 'default_point_id');
    }

    /** @return HasMany<BatchAllocation, $this> */
    public function allocations(): HasMany
    {
        return $this->hasMany(BatchAllocation::class, 'point_id');
    }

    /** @return HasMany<MealClaim, $this> */
    public function claims(): HasMany
    {
        return $this->hasMany(MealClaim::class, 'point_id');
    }
}
