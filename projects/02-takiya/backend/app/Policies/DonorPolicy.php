<?php

namespace App\Policies;

use App\Models\Donor;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class DonorPolicy extends StaffPolicy
{
    public function view(User $user, Model $model): bool
    {
        /** @var Donor $model */
        return $user->isStaff() || ($user->isDonor() && $model->user_id === $user->id);
    }
}
