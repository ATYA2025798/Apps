<?php

namespace App\Policies;

use App\Models\OrphanUpdate;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class OrphanUpdatePolicy extends StaffPolicy
{
    public function view(User $user, Model $model): bool
    {
        /** @var OrphanUpdate $model */
        if ($user->isStaff()) {
            return true;
        }
        if ($user->isAgent()) {
            return $model->orphan->agent_id === $user->id;
        }
        if ($user->isSponsor() && $user->sponsor) {
            return $model->visible_to_sponsor
                && $model->orphan->sponsorships()->where('sponsor_id', $user->sponsor->id)->exists();
        }

        return false;
    }
}
