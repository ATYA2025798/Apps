<?php

namespace App\Policies;

use App\Models\Center;
use App\Models\User;

class CenterPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isCenterStaff();
    }

    public function view(User $user, Center $center): bool
    {
        return $user->isAdmin() || ($user->isCenterStaff() && $user->center_id === $center->id);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Center $center): bool
    {
        return $user->isAdmin() || ($user->isCenterManager() && $user->center_id === $center->id);
    }

    public function delete(User $user, Center $center): bool
    {
        return $user->isAdmin();
    }

    public function deleteAny(User $user): bool
    {
        return $user->isAdmin();
    }
}
