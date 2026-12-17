<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\PharmacyFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pharmacy extends Model
{
    /** @use HasFactory<PharmacyFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['name', 'address', 'district', 'lat', 'lng', 'phone', 'working_hours', 'night_shift', 'public_listing', 'is_active'];

    protected function casts(): array
    {
        return [
            'lat' => 'float',
            'lng' => 'float',
            'night_shift' => 'boolean',
            'public_listing' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /** Shown in the public patient search: active and opted in. */
    public function scopePubliclyListed(Builder $q): Builder
    {
        return $q->where('is_active', true)->where('public_listing', true);
    }

    /** @return HasMany<Batch, $this> */
    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }

    /** @return HasMany<User, $this> */
    public function staff(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** @return HasMany<Dispense, $this> */
    public function dispenses(): HasMany
    {
        return $this->hasMany(Dispense::class);
    }
}
