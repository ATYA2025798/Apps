<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    protected $fillable = ['name', 'phone', 'email', 'password', 'locale', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active && $this->hasAnyRole([Role::Admin->value, Role::KitchenManager->value]);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(Role::Admin->value);
    }

    public function isStaff(): bool
    {
        return $this->hasAnyRole([Role::Admin->value, Role::KitchenManager->value]);
    }

    public function isDistributor(): bool
    {
        return $this->hasRole(Role::Distributor->value);
    }

    public function isDonor(): bool
    {
        return $this->hasRole(Role::Donor->value);
    }

    /** @return BelongsToMany<DistributionPoint, $this> */
    public function points(): BelongsToMany
    {
        return $this->belongsToMany(DistributionPoint::class);
    }

    /** @return HasOne<Donor, $this> */
    public function donor(): HasOne
    {
        return $this->hasOne(Donor::class);
    }
}
