<?php

namespace App\Policies;

use App\Models\MealClaim;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Claims are created only by distributors through the sync API; they are never edited or deleted from the dashboard. */
class MealClaimPolicy extends StaffPolicy
{
    public function view(User $user, Model $model): bool
    {
        /** @var MealClaim $model */
        return $user->isStaff() || ($user->isDistributor() && $model->distributor_id === $user->id);
    }

    public function create(User $user): bool
    {
        return $user->isDistributor();
    }

    public function update(User $user, Model $model): bool
    {
        return false;
    }

    /** Review (approve / void) a conflicting claim. */
    public function resolve(User $user, MealClaim $claim): bool
    {
        return $user->isStaff() && $claim->conflict_flag;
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
