<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;

class CustomerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && ($user->isFrontDesk());
    }

    public function view(User $user, Customer $record): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->is_active && ($user->isFrontDesk());
    }

    public function update(User $user, Customer $record): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, Customer $record): bool
    {
        return $user->is_active && ($user->isOwner());
    }

    public function deleteAny(User $user): bool
    {
        return $user->is_active && ($user->isOwner());
    }
}
