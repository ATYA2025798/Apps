<?php

namespace App\Policies;

use App\Models\Merchant;
use App\Models\User;

class MerchantPolicy extends StaffManaged
{
    /** A merchant user may view his own store profile. */
    public function view(User $user, mixed $model): bool
    {
        /** @var Merchant $model */
        return parent::view($user, $model) || ($user->is_active && $user->isMerchant() && $user->merchant_id === $model->id);
    }

    public function delete(User $user, mixed $model): bool
    {
        /** @var Merchant $model */
        return parent::delete($user, $model) && ! $model->orders()->exists();
    }
}
