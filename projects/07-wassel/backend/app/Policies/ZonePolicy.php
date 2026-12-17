<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Zone;

class ZonePolicy extends StaffManaged
{
    public function delete(User $user, mixed $model): bool
    {
        /** @var Zone $model */
        return parent::delete($user, $model) && ! $model->orders()->exists();
    }
}
