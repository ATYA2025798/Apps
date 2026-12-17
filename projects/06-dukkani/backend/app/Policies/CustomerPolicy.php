<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Cashiers see customers and balances (to sell on credit / take payments) and may add a customer; editing limits is owner-only. */
class CustomerPolicy extends ShopPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->staff($user);
    }

    public function view(User $user, Model $model): bool
    {
        return $this->staff($user) && $this->sameShop($user, $model);
    }

    public function create(User $user): bool
    {
        return $this->staff($user);
    }

    public function recordPayment(User $user, Model $model): bool
    {
        return $this->staff($user) && $this->sameShop($user, $model);
    }

    public function adjust(User $user, Model $model): bool
    {
        return $this->owner($user) && $this->sameShop($user, $model);
    }

    /** A customer with ledger history is never deleted (the book must stay complete). */
    public function delete(User $user, Model $model): bool
    {
        return parent::delete($user, $model) && ! $model->ledgerEntries()->exists();
    }
}
