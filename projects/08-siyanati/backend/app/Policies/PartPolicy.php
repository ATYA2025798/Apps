<?php

namespace App\Policies;

use App\Models\Part;
use App\Models\User;

class PartPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && ($user->isFrontDesk() || $user->isTechnician());
    }

    public function view(User $user, Part $record): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->is_active && ($user->isFrontDesk());
    }

    public function update(User $user, Part $record): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, Part $record): bool
    {
        return $user->is_active && ($user->isOwner());
    }

    public function deleteAny(User $user): bool
    {
        return $user->is_active && ($user->isOwner());
    }
}
