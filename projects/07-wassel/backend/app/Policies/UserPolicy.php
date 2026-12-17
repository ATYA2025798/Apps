<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function view(User $user, User $model): bool
    {
        return $this->viewAny($user) || $user->id === $model->id;
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, User $model): bool
    {
        return $this->viewAny($user);
    }

    /** Never yourself. */
    public function delete(User $user, User $model): bool
    {
        return $this->viewAny($user) && $user->id !== $model->id;
    }
}
