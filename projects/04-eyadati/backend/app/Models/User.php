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
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * Everyone who signs in: clinic staff (clinic_admin, receptionist), doctors (dashboard + app)
 * and patients (app, OTP login). Patients' clinic-specific contact rows live in `patients`.
 */
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    protected $fillable = ['name', 'phone', 'email', 'password', 'locale', 'is_active', 'clinic_id'];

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
        return $this->is_active && $this->clinic_id !== null && $this->hasAnyRole(Role::dashboardRoles());
    }

    public function isClinicAdmin(): bool
    {
        return $this->hasRole(Role::ClinicAdmin->value);
    }

    public function isReceptionist(): bool
    {
        return $this->hasRole(Role::Receptionist->value);
    }

    /** Front-office staff of a clinic (admin or receptionist). */
    public function isStaff(): bool
    {
        return $this->clinic_id !== null && $this->hasAnyRole([Role::ClinicAdmin->value, Role::Receptionist->value]);
    }

    public function isDoctor(): bool
    {
        return $this->hasRole(Role::Doctor->value);
    }

    public function isPatient(): bool
    {
        return $this->hasRole(Role::Patient->value);
    }

    /** @return BelongsTo<Clinic, $this> */
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    /** The doctor profile of a doctor user. @return HasOne<Doctor, $this> */
    public function doctor(): HasOne
    {
        return $this->hasOne(Doctor::class);
    }

    /** Patient rows (one per clinic) linked to this app account. @return HasMany<Patient, $this> */
    public function patients(): HasMany
    {
        return $this->hasMany(Patient::class);
    }

    /** Phones that ring for this person. @return HasMany<PushDevice, $this> */
    public function pushDevices(): HasMany
    {
        return $this->hasMany(PushDevice::class);
    }

    /** Users a clinic admin may manage: staff and doctors of the same clinic. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if (! $user->isClinicAdmin()) {
            return $query->whereKey($user->id);
        }

        return $query->where('clinic_id', $user->clinic_id);
    }
}
