<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Base policy: the owner manages everything in his own shop; cashiers get nothing unless a subclass allows it.
 * Records of another shop are never visible (checked on every record-level ability).
 */
abstract class ShopPolicy
{
    protected function sameShop(User $user, Model $model): bool
    {
        return $user->shop_id !== null && (int) $model->getAttribute('shop_id') === (int) $user->shop_id;
    }

    protected function owner(User $user): bool
    {
        return $user->is_active && $user->shop_id !== null && $user->isOwner();
    }

    protected function staff(User $user): bool
    {
        return $user->is_active && $user->shop_id !== null && ($user->isOwner() || $user->isCashier());
    }

    public function viewAny(User $user): bool
    {
        return $this->owner($user);
    }

    public function view(User $user, Model $model): bool
    {
        return $this->owner($user) && $this->sameShop($user, $model);
    }

    public function create(User $user): bool
    {
        return $this->owner($user);
    }

    public function update(User $user, Model $model): bool
    {
        return $this->owner($user) && $this->sameShop($user, $model);
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->owner($user) && $this->sameShop($user, $model);
    }

    public function deleteAny(User $user): bool
    {
        return $this->owner($user);
    }

    public function restore(User $user, Model $model): bool
    {
        return $this->owner($user) && $this->sameShop($user, $model);
    }

    public function forceDelete(User $user, Model $model): bool
    {
        return false;
    }
}
