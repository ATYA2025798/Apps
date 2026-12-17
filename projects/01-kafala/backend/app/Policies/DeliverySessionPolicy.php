<?php

namespace App\Policies;

use App\Models\DeliverySession;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class DeliverySessionPolicy extends StaffPolicy
{
    public function view(User $user, Model $model): bool
    {
        /** @var DeliverySession $model */
        return $user->isStaff() || ($user->isAgent() && $model->agent_id === $user->id);
    }

    public function create(User $user): bool
    {
        return $user->isAgent();
    }
}
