<?php

namespace App\Policies;

use App\Models\User;
use App\Policies\Concerns\StaffPolicy;
use Illuminate\Database\Eloquent\Model;

/** Sessions are closed by collectors (API); staff confirm them. */
class CollectionSessionPolicy extends StaffPolicy
{
    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Model $model): bool
    {
        return $user->is_active && $user->isStaff();
    }

    public function delete(User $user, Model $model): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
