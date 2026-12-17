<?php

namespace App\Policies;

use App\Models\Group;
use App\Models\User;

/** Shared role checks. Office = admin or registrar; trainers only reach their own groups. */
trait Concerns
{
    protected function admin(User $user): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    protected function office(User $user): bool
    {
        return $user->isOffice();
    }

    protected function ownsGroup(User $user, ?Group $group): bool
    {
        return $user->is_active && $user->isTrainer() && $group !== null
            && $user->trainer !== null && $group->trainer_id === $user->trainer->id;
    }
}
