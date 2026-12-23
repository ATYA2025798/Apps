<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * Everyone who signs in: admin and registrar (dashboard), trainers (dashboard + app),
 * students (app). Trainer/student profiles live in `trainers` / `students`.
 */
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

    public function isAdmin(): bool
    {
        return $this->hasRole(Role::Admin->value);
    }

    public function isRegistrar(): bool
    {
        return $this->hasRole(Role::Registrar->value);
    }

    /** Front office: admin or registrar. */
    public function isOffice(): bool
    {
        return $this->is_active && $this->hasAnyRole([Role::Admin->value, Role::Registrar->value]);
    }

    public function isTrainer(): bool
    {
        return $this->hasRole(Role::Trainer->value);
    }

    public function isStudent(): bool
    {
        return $this->hasRole(Role::Student->value);
    }

    public function primaryRole(): ?Role
    {
        foreach (Role::cases() as $role) {
            if ($this->hasRole($role->value)) {
                return $role;
            }
        }

        return null;
    }

    /** @return HasOne<Trainer, $this> */
    public function trainer(): HasOne
    {
        return $this->hasOne(Trainer::class);
    }

    /** @return HasOne<Student, $this> */
    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    /** Phones that ring for this person. @return HasMany<PushDevice, $this> */
    public function pushDevices(): HasMany
    {
        return $this->hasMany(PushDevice::class);
    }

    /** Active accounts of the students who attend this group now. @param Builder<User> $query */
    public function scopeAttendingGroup(Builder $query, int $groupId): Builder
    {
        return $query->where('is_active', true)->whereHas('student.enrollments', fn (Builder $e) => $e->attending()->where('group_id', $groupId));
    }
}
