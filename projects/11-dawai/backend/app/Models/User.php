<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    protected static function booted(): void
    {
        // A deactivated account loses every API token at once, so the app can't keep calling auth/me or notifications.
        static::updated(function (User $user): void {
            if ($user->wasChanged('is_active') && ! $user->is_active) {
                $user->tokens()->delete();
            }
        });
    }

    protected $fillable = ['pharmacy_id', 'name', 'phone', 'email', 'password', 'locale', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /** Dashboard: network admin, and pharmacy owners (own pharmacy). Pharmacists and patients use the app. */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active && ($this->isAdmin() || ($this->isOwner() && $this->pharmacy_id !== null));
    }

    public function roleEnum(): ?Role
    {
        foreach (Role::cases() as $role) {
            if ($this->hasRole($role->value)) {
                return $role;
            }
        }

        return null;
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(Role::Admin->value);
    }

    public function isOwner(): bool
    {
        return $this->hasRole(Role::PharmacyOwner->value);
    }

    public function isPharmacist(): bool
    {
        return $this->hasRole(Role::Pharmacist->value);
    }

    public function isPatient(): bool
    {
        return $this->hasRole(Role::Patient->value);
    }

    /** Pharmacy staff (owner or pharmacist) attached to a pharmacy. */
    public function isStaff(): bool
    {
        return $this->pharmacy_id !== null && ($this->isOwner() || $this->isPharmacist());
    }

    /** @return BelongsTo<Pharmacy, $this> */
    public function pharmacy(): BelongsTo
    {
        return $this->belongsTo(Pharmacy::class);
    }

    /** @return HasMany<AvailabilityAlert, $this> */
    public function availabilityAlerts(): HasMany
    {
        return $this->hasMany(AvailabilityAlert::class);
    }

    /** Phones that ring for this person. @return HasMany<PushDevice, $this> */
    public function pushDevices(): HasMany
    {
        return $this->hasMany(PushDevice::class);
    }
}
