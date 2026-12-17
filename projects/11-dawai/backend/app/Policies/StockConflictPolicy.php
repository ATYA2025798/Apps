<?php

namespace App\Policies;

use App\Models\StockConflict;
use App\Models\User;

class StockConflictPolicy extends PharmacyRecordPolicy
{
    /** Resolving = the owner of that pharmacy. */
    public function resolve(User $user, StockConflict $conflict): bool
    {
        return $user->isOwner() && $conflict->samePharmacyAs($user) && $conflict->resolved_at === null;
    }
}
