<?php

namespace App\Policies;

use App\Models\User;

/** The check-in log is append-only: created by scans, never edited. */
class CheckInPolicy extends StaffPolicy
{
    public function create(User $user): bool
    {
        return $user->isReception();
    }

    public function update(User $user, mixed $model): bool
    {
        return false;
    }

    public function delete(User $user, mixed $model): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function before(User $user): ?bool
    {
        return $user->is_active ? null : false;
    }

    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function view(User $user, mixed $model): bool
    {
        return $user->isStaff();
    }
}
