<?php

namespace App\Policies;

use App\Models\ExchangeOffer;
use App\Models\User;

/** The exchange board is visible to all pharmacy staff of the network; offers are managed by their own pharmacy. */
class ExchangeOfferPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isStaff();
    }

    public function view(User $user, ExchangeOffer $offer): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->isStaff();
    }

    public function update(User $user, ExchangeOffer $offer): bool
    {
        return $user->isOwner() && $offer->samePharmacyAs($user);
    }

    public function delete(User $user, ExchangeOffer $offer): bool
    {
        return false;
    }

    public function request(User $user, ExchangeOffer $offer): bool
    {
        return $user->isStaff() && ! $offer->samePharmacyAs($user);
    }
}
