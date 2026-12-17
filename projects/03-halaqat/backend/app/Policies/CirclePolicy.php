<?php

namespace App\Policies;

use App\Models\Circle;
use App\Models\User;

class CirclePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isCenterStaff() || $user->isTeacher();
    }

    public function view(User $user, Circle $circle): bool
    {
        return $user->isAdmin()
            || ($user->isCenterStaff() && $user->center_id === $circle->center_id)
            || ($user->isTeacher() && $circle->teacher_id === $user->id);
    }

    public function create(User $user): bool
    {
        return $user->canManage();
    }

    public function update(User $user, Circle $circle): bool
    {
        return $user->isAdmin() || ($user->isCenterManager() && $user->center_id === $circle->center_id);
    }

    public function delete(User $user, Circle $circle): bool
    {
        return $this->update($user, $circle);
    }

    public function deleteAny(User $user): bool
    {
        return $user->canManage();
    }
}
