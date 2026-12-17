<?php

namespace App\Policies;

use App\Models\Assessment;
use App\Models\User;

class AssessmentPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->dashboard($user);
    }

    public function view(User $user, Assessment $assessment): bool
    {
        return $this->visible($user, $assessment);
    }

    public function create(User $user): bool
    {
        return false; // the field app submits through the API
    }

    public function update(User $user, Assessment $assessment): bool
    {
        return false; // only through review decisions (versioned)
    }

    /** Approve / return / reject: a reviewer of the unit's area, or an admin. */
    public function review(User $user, Assessment $assessment): bool
    {
        if (! $user->is_active) {
            return false;
        }

        return $user->isAdmin() || ($user->isReviewer() && $user->worksIn((int) $assessment->unit?->building?->area_id));
    }

    public function delete(User $user, Assessment $assessment): bool
    {
        return false;
    }
}
