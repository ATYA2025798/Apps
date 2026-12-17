<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/** Shop staff: owner, receptionist, technician. Customers have no account. */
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
        return $this->is_active && $this->hasAnyRole(Role::dashboardRoles());
    }

    public function isOwner(): bool
    {
        return $this->hasRole(Role::Owner->value);
    }

    public function isReceptionist(): bool
    {
        return $this->hasRole(Role::Receptionist->value);
    }

    /** Front desk: owner or receptionist (intake, invoices, hand-over). */
    public function isFrontDesk(): bool
    {
        return $this->hasAnyRole([Role::Owner->value, Role::Receptionist->value]);
    }

    public function isTechnician(): bool
    {
        return $this->hasRole(Role::Technician->value);
    }

    /** @return HasMany<Ticket, $this> */
    public function assignedTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'technician_id');
    }

    public function scopeTechnicians(Builder $query): Builder
    {
        return $query->role(Role::Technician->value)->where('is_active', true);
    }

    /** Users the signed-in user may manage: the owner sees everyone, others only themselves. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->isOwner() ? $query : $query->whereKey($user->id);
    }
}
