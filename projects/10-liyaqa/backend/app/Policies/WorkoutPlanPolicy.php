<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WorkoutPlan;

class WorkoutPlanPolicy extends StaffPolicy
{
    public function view(User $user, mixed $model): bool
    {
        /** @var WorkoutPlan $model */
        return $user->isReception() || ($model->member && ($model->member->user_id === $user->id || $user->trains($model->member)));
    }
}
