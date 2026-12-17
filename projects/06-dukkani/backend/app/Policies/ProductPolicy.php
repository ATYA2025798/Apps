<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Cashiers can read the catalogue (to sell); only the owner edits it. */
class ProductPolicy extends ShopPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->staff($user);
    }

    public function view(User $user, Model $model): bool
    {
        return $this->staff($user) && $this->sameShop($user, $model);
    }

    /** Purchase cost and margin are owner-only (cashiers never see profit). */
    public function viewCost(User $user): bool
    {
        return $this->owner($user);
    }

    public function adjustStock(User $user, Model $model): bool
    {
        return $this->owner($user) && $this->sameShop($user, $model);
    }
}
