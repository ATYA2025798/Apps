<?php

namespace App\Policies;

use App\Models\Sponsor;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class SponsorPolicy extends StaffPolicy
{
    public function view(User $user, Model $model): bool
    {
        /** @var Sponsor $model */
        return $user->isStaff() || ($user->isSponsor() && $model->user_id === $user->id);
    }
}
