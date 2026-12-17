<?php

namespace App\Policies;

use App\Models\Orphan;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class OrphanPolicy extends StaffPolicy
{
    /** Staff: all. Agent: only orphans assigned to him. Sponsor: only orphans he sponsors (any status). */
    public function view(User $user, Model $model): bool
    {
        /** @var Orphan $model */
        if ($user->isStaff()) {
            return true;
        }
        if ($user->isAgent()) {
            return $model->agent_id === $user->id;
        }
        if ($user->isSponsor() && $user->sponsor) {
            return $model->sponsorships()->where('sponsor_id', $user->sponsor->id)->exists();
        }

        return false;
    }

    /** Field agent may post updates for his assigned orphans; staff for any. */
    public function addUpdate(User $user, Orphan $orphan): bool
    {
        return $user->isStaff() || ($user->isAgent() && $orphan->agent_id === $user->id);
    }
}
