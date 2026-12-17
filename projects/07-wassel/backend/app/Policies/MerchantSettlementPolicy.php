<?php

namespace App\Policies;

use App\Enums\MerchantSettlementStatus;
use App\Models\MerchantSettlement;
use App\Models\User;

class MerchantSettlementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && ($user->isStaff() || $user->isMerchant());
    }

    public function view(User $user, MerchantSettlement $s): bool
    {
        return $user->is_active && ($user->isStaff() || ($user->isMerchant() && $user->merchant_id === $s->merchant_id));
    }

    /** Paying merchants is a finance decision: admins only. */
    public function create(User $user): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function markPaid(User $user, MerchantSettlement $s): bool
    {
        return $this->create($user) && $s->status === MerchantSettlementStatus::Pending;
    }

    public function update(User $user, MerchantSettlement $s): bool
    {
        return false;
    }

    public function delete(User $user, MerchantSettlement $s): bool
    {
        return false;
    }
}
