<?php

namespace App\Policies;

use App\Models\Measurement;
use App\Models\User;

class MeasurementPolicy extends StaffPolicy
{
    public function view(User $user, mixed $model): bool
    {
        /** @var Measurement $model */
        return $user->isReception() || ($model->member && ($model->member->user_id === $user->id || $user->trains($model->member)));
    }
}
