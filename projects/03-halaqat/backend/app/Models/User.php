<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * Every person who signs in: dashboard staff (admin, center_manager, supervisor),
 * teachers and parents (mobile app). Parents' name + phone live here (spec "parents").
 */
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    protected $fillable = ['name', 'phone', 'email', 'password', 'locale', 'is_active', 'center_id'];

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

    public function isCenterManager(): bool
    {
        return $this->hasRole(Role::CenterManager->value);
    }

    public function isSupervisor(): bool
    {
        return $this->hasRole(Role::Supervisor->value);
    }

    /** Center manager or supervisor (scoped to their center). */
    public function isCenterStaff(): bool
    {
        return $this->center_id !== null && $this->hasAnyRole([Role::CenterManager->value, Role::Supervisor->value]);
    }

    /** Can create/update center data (admin or center manager). */
    public function canManage(): bool
    {
        return $this->isAdmin() || $this->isCenterManager();
    }

    public function isTeacher(): bool
    {
        return $this->hasRole(Role::Teacher->value);
    }

    public function isParent(): bool
    {
        return $this->hasRole(Role::Parent->value);
    }

    /** @return BelongsTo<Center, $this> */
    public function center(): BelongsTo
    {
        return $this->belongsTo(Center::class);
    }

    /** Circles this user teaches. @return HasMany<Circle, $this> */
    public function circles(): HasMany
    {
        return $this->hasMany(Circle::class, 'teacher_id');
    }

    /** Children of a parent. @return HasMany<Student, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(Student::class, 'parent_id');
    }

    /** Phones that ring for this person. @return HasMany<PushDevice, $this> */
    public function pushDevices(): HasMany
    {
        return $this->hasMany(PushDevice::class);
    }

    /** Users a dashboard user may manage: admin → all; center manager → own center staff + parents of its students. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }
        if (! $user->isCenterManager()) {
            return $query->whereKey($user->id);
        }

        return $query->where(fn (Builder $q) => $q
            ->where('center_id', $user->center_id)
            ->orWhereIn('id', Student::query()->visibleTo($user)->whereNotNull('parent_id')->select('parent_id')));
    }
}
