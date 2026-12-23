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

    /** Dashboard: admin + reception (trainers and members use the app). */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active && $this->hasAnyRole([Role::Admin->value, Role::Reception->value]);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(Role::Admin->value);
    }

    public function isReception(): bool
    {
        return $this->hasRole(Role::Reception->value);
    }

    /** Front-desk staff: admin or reception. */
    public function isStaff(): bool
    {
        return $this->hasAnyRole([Role::Admin->value, Role::Reception->value]);
    }

    public function isTrainer(): bool
    {
        return $this->hasRole(Role::Trainer->value);
    }

    public function isMember(): bool
    {
        return $this->hasRole(Role::Member->value);
    }

    /** @return HasOne<Trainer, $this> */
    public function trainer(): HasOne
    {
        return $this->hasOne(Trainer::class);
    }

    /** @return HasOne<Member, $this> */
    public function member(): HasOne
    {
        return $this->hasOne(Member::class);
    }

    /** Phones that ring for this person. @return HasMany<PushDevice, $this> */
    public function pushDevices(): HasMany
    {
        return $this->hasMany(PushDevice::class);
    }

    /** Is this user the trainer assigned to $member? */
    public function trains(Member $member): bool
    {
        return $this->isTrainer() && $this->trainer !== null
            && $this->trainer->members()->whereKey($member->id)->exists();
    }
}
