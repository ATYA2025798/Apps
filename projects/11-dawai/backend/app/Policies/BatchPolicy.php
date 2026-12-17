<?php

namespace App\Policies;

use App\Models\Batch;
use App\Models\User;

class BatchPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isStaff();
    }

    public function view(User $user, Batch $batch): bool
    {
        return $user->isAdmin() || ($user->isStaff() && $batch->samePharmacyAs($user));
    }

    /** Receiving goods: owner and pharmacists of the pharmacy. */
    public function create(User $user): bool
    {
        return $user->isStaff();
    }

    /** Prices / supplier / stock adjustment: the owner only. */
    public function update(User $user, Batch $batch): bool
    {
        return $user->isOwner() && $batch->samePharmacyAs($user);
    }

    public function delete(User $user, Batch $batch): bool
    {
        return false; // stock leaves through movements only
    }
}
