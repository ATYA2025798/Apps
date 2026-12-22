<?php

namespace App\Policies;

use App\Models\User;

/** Admin manages every account. A pharmacy owner manages the pharmacists of their own pharmacy. */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isOwner();
    }

    public function view(User $user, User $model): bool
    {
        return $user->isAdmin() || $user->id === $model->id || $this->ownsStaff($user, $model);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isOwner();
    }

    public function update(User $user, User $model): bool
    {
        return $user->isAdmin() || $this->ownsStaff($user, $model);
    }

    public function delete(User $user, User $model): bool
    {
        return $user->id !== $model->id && ($user->isAdmin() || $this->ownsStaff($user, $model));
    }

    private function ownsStaff(User $owner, User $model): bool
    {
        return $owner->isOwner() && $owner->pharmacy_id !== null && (int) $model->pharmacy_id === (int) $owner->pharmacy_id && $model->isPharmacist();
    }
}
