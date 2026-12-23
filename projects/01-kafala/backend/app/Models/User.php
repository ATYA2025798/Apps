<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
        return $this->is_active && $this->hasAnyRole([Role::Admin->value, Role::Officer->value]);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(Role::Admin->value);
    }

    public function isStaff(): bool
    {
        return $this->hasAnyRole([Role::Admin->value, Role::Officer->value]);
    }

    public function isAgent(): bool
    {
        return $this->hasRole(Role::Agent->value);
    }

    public function isSponsor(): bool
    {
        return $this->hasRole(Role::Sponsor->value);
    }

    /** @return HasOne<Sponsor, $this> */
    public function sponsor(): HasOne
    {
        return $this->hasOne(Sponsor::class);
    }

    /** Phones that ring for this person. @return HasMany<PushDevice, $this> */
    public function pushDevices(): HasMany
    {
        return $this->hasMany(PushDevice::class);
    }

    /** @return HasMany<Orphan, $this> */
    public function assignedOrphans(): HasMany
    {
        return $this->hasMany(Orphan::class, 'agent_id');
    }

    /** @return HasMany<DeliverySession, $this> */
    public function deliverySessions(): HasMany
    {
        return $this->hasMany(DeliverySession::class, 'agent_id');
    }
}
