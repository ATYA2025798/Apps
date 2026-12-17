<?php

namespace App\Policies;

use App\Models\Allocation;
use App\Models\User;

class AllocationPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->dashboard($user);
    }

    public function view(User $user, Allocation $allocation): bool
    {
        return $this->visible($user, $allocation);
    }

    /** Admin (any partner) or a partner user (own cases) — details enforced by AllocateFunds. */
    public function create(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || ($user->isPartner() && $user->partner_id !== null));
    }

    public function update(User $user, Allocation $allocation): bool
    {
        return false;
    }

    public function delete(User $user, Allocation $allocation): bool
    {
        return false;
    }
}
