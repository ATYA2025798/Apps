<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;

/** Customers and their saved addresses: staff manage them; merchants look up their own customers when ordering. */
class CustomerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && ($user->isStaff() || $user->isMerchant());
    }

    public function view(User $user, Customer $customer): bool
    {
        return $user->is_active && Customer::query()->whereKey($customer->id)->visibleTo($user)->exists();
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->isStaff();
    }

    public function update(User $user, Customer $customer): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, Customer $customer): bool
    {
        return $user->is_active && $user->isAdmin() && ! $customer->orders()->exists();
    }
}
