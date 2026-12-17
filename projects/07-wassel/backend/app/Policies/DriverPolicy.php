<?php

namespace App\Policies;

use App\Models\Driver;
use App\Models\User;

class DriverPolicy extends StaffManaged
{
    public function delete(User $user, mixed $model): bool
    {
        /** @var Driver $model */
        return parent::delete($user, $model) && ! $model->orders()->exists();
    }
}
