<?php

namespace App\Policies;

use App\Models\Sponsorship;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class SponsorshipPolicy extends StaffPolicy
{
    public function view(User $user, Model $model): bool
    {
        /** @var Sponsorship $model */
        return $user->isStaff() || ($user->isSponsor() && $user->sponsor?->id === $model->sponsor_id);
    }
}
