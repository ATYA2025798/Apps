<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Sales are created from the app by both roles; a cashier sees only his own receipts; nobody edits or deletes them. */
class SalePolicy extends ShopPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->staff($user);
    }

    public function view(User $user, Model $model): bool
    {
        return $this->sameShop($user, $model)
            && ($this->owner($user) || ($this->staff($user) && (int) $model->getAttribute('cashier_id') === $user->id));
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

    public function review(User $user, Model $model): bool
    {
        return $this->owner($user) && $this->sameShop($user, $model);
    }
}
