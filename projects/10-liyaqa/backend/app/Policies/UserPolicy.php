<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy extends StaffPolicy
{
    public function viewAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, mixed $model): bool
    {
        return false;
    }

    public function delete(User $user, mixed $model): bool
    {
        return false; // admins deactivate accounts instead (keeps audit trail); also blocks self-delete
    }
}
