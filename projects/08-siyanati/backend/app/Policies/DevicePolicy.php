<?php

namespace App\Policies;

use App\Models\Device;
use App\Models\User;

class DevicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && ($user->isFrontDesk());
    }

    public function view(User $user, Device $record): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->is_active && ($user->isFrontDesk());
    }

    public function update(User $user, Device $record): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, Device $record): bool
    {
        return $user->is_active && ($user->isOwner());
    }

    public function deleteAny(User $user): bool
    {
        return $user->is_active && ($user->isOwner());
    }
}
