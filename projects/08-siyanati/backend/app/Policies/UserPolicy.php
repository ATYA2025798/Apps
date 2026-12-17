<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && ($user->isOwner());
    }

    public function view(User $user, User $record): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->is_active && ($user->isOwner());
    }

    public function update(User $user, User $record): bool
    {
        return $user->is_active && ($user->isOwner() || $record->id === $user->id);
    }

    /** The owner cannot delete himself. */
    public function delete(User $user, User $record): bool
    {
        return $user->is_active && $user->isOwner() && $record->id !== $user->id;
    }

    public function deleteAny(User $user): bool
    {
        return $user->is_active && ($user->isOwner());
    }
}
