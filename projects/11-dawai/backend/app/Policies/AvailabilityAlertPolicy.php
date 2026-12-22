<?php

namespace App\Policies;

use App\Models\AvailabilityAlert;
use App\Models\User;

/** A patient sees and deletes only their own alerts; the admin can list them for support. */
class AvailabilityAlertPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isPatient();
    }

    public function view(User $user, AvailabilityAlert $alert): bool
    {
        return $user->isAdmin() || (int) $alert->user_id === (int) $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isPatient();
    }

    public function update(User $user, AvailabilityAlert $alert): bool
    {
        return false;
    }

    public function delete(User $user, AvailabilityAlert $alert): bool
    {
        return (int) $alert->user_id === (int) $user->id;
    }
}
