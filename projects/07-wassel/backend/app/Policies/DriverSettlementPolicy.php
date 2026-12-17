<?php

namespace App\Policies;

use App\Models\DriverSettlement;
use App\Models\User;

class DriverSettlementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && ($user->isStaff() || $user->isDriver());
    }

    public function view(User $user, DriverSettlement $s): bool
    {
        return $user->is_active && ($user->isStaff() || ($user->isDriver() && $user->driver?->id === $s->driver_id));
    }

    /** Receiving the cash: dispatcher or admin. */
    public function close(User $user, DriverSettlement $s): bool
    {
        return $user->is_active && $user->isStaff() && $s->isOpen();
    }

    public function create(User $user): bool
    {
        return false; // opened automatically by the first delivered order
    }

    public function update(User $user, DriverSettlement $s): bool
    {
        return false; // only through "close"
    }

    public function delete(User $user, DriverSettlement $s): bool
    {
        return false; // money history is never deleted
    }
}
