<?php

namespace App\Policies;

use App\Models\TransferRequest;
use App\Models\User;

class TransferRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isStaff();
    }

    public function view(User $user, TransferRequest $t): bool
    {
        return $user->isAdmin() || ($user->isStaff() && in_array((int) $user->pharmacy_id, [(int) $t->from_pharmacy_id, (int) $t->to_pharmacy_id], true));
    }

    public function create(User $user): bool
    {
        return false; // created from an offer (ExchangeOfferPolicy::request)
    }

    public function update(User $user, TransferRequest $t): bool
    {
        return false;
    }

    public function delete(User $user, TransferRequest $t): bool
    {
        return false;
    }

    /** accept / reject / ship */
    public function actAsSeller(User $user, TransferRequest $t): bool
    {
        return $user->isStaff() && (int) $user->pharmacy_id === (int) $t->from_pharmacy_id;
    }

    /** receive / cancel */
    public function actAsBuyer(User $user, TransferRequest $t): bool
    {
        return $user->isStaff() && (int) $user->pharmacy_id === (int) $t->to_pharmacy_id;
    }
}
