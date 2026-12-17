<?php

namespace App\Policies;

use App\Models\User;

/** Reference data: admins manage it, dispatchers read it. */
abstract class StaffManaged
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->isStaff();
    }

    public function view(User $user, mixed $model): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function update(User $user, mixed $model): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, mixed $model): bool
    {
        return $this->create($user);
    }

    public function restore(User $user, mixed $model): bool
    {
        return $this->create($user);
    }
}
