<?php

namespace App\Policies;

use App\Models\User;
use App\Policies\Concerns\StaffPolicy;
use Illuminate\Database\Eloquent\Model;

/** Only the admin manages accounts; nobody deletes their own account. */
class UserPolicy extends StaffPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function delete(User $user, Model $model): bool
    {
        return parent::delete($user, $model) && $user->id !== $model->getKey();
    }
}
