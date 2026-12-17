<?php

namespace App\Policies\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Dashboard policy: staff (admin + accountant) can view; writes go to the roles in static::writers().
 * Collectors and subscribers never use the dashboard; their API access is scoped in controllers.
 */
abstract class StaffPolicy
{
    /** @return list<string> 'admin' | 'accountant' */
    protected function writers(): array
    {
        return ['admin'];
    }

    protected function canWrite(User $user): bool
    {
        return $user->is_active && $user->hasAnyRole($this->writers());
    }

    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->isStaff();
    }

    public function view(User $user, Model $model): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->canWrite($user);
    }

    public function update(User $user, Model $model): bool
    {
        return $this->canWrite($user);
    }

    public function delete(User $user, Model $model): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function deleteAny(User $user): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function restore(User $user, Model $model): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function forceDelete(User $user, Model $model): bool
    {
        return false;
    }
}
