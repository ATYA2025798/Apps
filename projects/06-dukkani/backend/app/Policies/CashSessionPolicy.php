<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Each user opens/closes his own drawer; the owner sees all sessions of the shop. */
class CashSessionPolicy extends ShopPolicy
{
    public function view(User $user, Model $model): bool
    {
        return $this->sameShop($user, $model) && ($this->owner($user) || (int) $model->getAttribute('user_id') === $user->id);
    }

    public function create(User $user): bool
    {
        return $this->staff($user);
    }

    public function update(User $user, Model $model): bool
    {
        return false;
    }

    public function delete(User $user, Model $model): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
