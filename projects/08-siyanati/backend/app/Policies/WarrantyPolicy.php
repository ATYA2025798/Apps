<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Warranty;

/** Warranties are created on delivery; the owner may correct them. */
class WarrantyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && ($user->isFrontDesk());
    }

    public function view(User $user, Warranty $record): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->is_active && (false);
    }

    /** The owner may extend or correct a warranty. */
    public function update(User $user, Warranty $record): bool
    {
        return $user->is_active && $user->isOwner();
    }

    public function delete(User $user, Warranty $record): bool
    {
        return $user->is_active && ($user->isOwner());
    }

    public function deleteAny(User $user): bool
    {
        return $user->is_active && ($user->isOwner());
    }
}
