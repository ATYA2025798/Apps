<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** The owner manages the shop's cashiers; he cannot delete himself. */
class UserPolicy extends ShopPolicy
{
    public function view(User $user, Model $model): bool
    {
        return ($this->owner($user) && $this->sameShop($user, $model)) || $user->is($model);
    }

    public function delete(User $user, Model $model): bool
    {
        return parent::delete($user, $model) && ! $user->is($model);
    }
}
