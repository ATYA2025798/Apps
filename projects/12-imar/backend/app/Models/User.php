<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * Staff (admin, reviewer), partner portal users (partner_id set) and field engineers (mobile app).
 * Home owners never get a user: they sign in to their case with file number + access code.
 */
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    protected $fillable = ['name', 'phone', 'email', 'password', 'locale', 'is_active', 'partner_id'];

    protected $hidden = ['password', 'remember_token'];

    /** Same defaults as the table, so freshly created models agree with the database. */
    protected $attributes = ['is_active' => true, 'locale' => 'ar'];

    /** @var list<int>|null */
    private ?array $areaIdsCache = null;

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
        if (! $this->is_active || ! $this->hasAnyRole(Role::dashboardRoles())) {
            return false;
        }

        return ! $this->isPartner() || $this->partner_id !== null;
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(Role::Admin->value);
    }

    public function isReviewer(): bool
    {
        return $this->hasRole(Role::Reviewer->value);
    }

    public function isPartner(): bool
    {
        return $this->hasRole(Role::Partner->value);
    }

    public function isEngineer(): bool
    {
        return $this->hasRole(Role::Engineer->value);
    }

    /** @return BelongsTo<Partner, $this> */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    /** Areas assigned to an engineer or reviewer. @return BelongsToMany<Area, $this> */
    public function areas(): BelongsToMany
    {
        return $this->belongsToMany(Area::class)->withTimestamps();
    }

    /** @return list<int> */
    public function areaIds(): array
    {
        return $this->areaIdsCache ??= $this->areas()->pluck('areas.id')->map(fn ($id) => (int) $id)->all();
    }

    public function forgetAreaIds(): void
    {
        $this->areaIdsCache = null;
    }

    public function worksIn(int $areaId): bool
    {
        return in_array($areaId, $this->areaIds(), true);
    }

    /** Only admins manage users; everyone else sees themselves. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->isAdmin() ? $query : $query->whereKey($user->id);
    }
}
