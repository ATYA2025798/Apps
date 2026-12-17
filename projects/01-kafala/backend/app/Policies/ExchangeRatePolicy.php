<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Officers can read rates; only the admin sets them (spec: admin owns settings and exchange rates). */
class ExchangeRatePolicy extends StaffPolicy
{
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Model $model): bool
    {
        return $user->isAdmin();
    }
}
