<?php

namespace App\Policies;

use App\Models\DuplicateFlag;
use App\Models\User;

class DuplicateFlagPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->staff($user);
    }

    public function view(User $user, DuplicateFlag $flag): bool
    {
        return $this->staff($user) && $this->visible($user, $flag);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, DuplicateFlag $flag): bool
    {
        return false;
    }

    /** Merge / dismiss: admin, or a reviewer working in the area of either unit. */
    public function resolve(User $user, DuplicateFlag $flag): bool
    {
        return $this->staff($user) && $this->visible($user, $flag);
    }

    public function delete(User $user, DuplicateFlag $flag): bool
    {
        return false;
    }
}
