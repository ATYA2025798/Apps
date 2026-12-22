<?php

namespace App\Policies;

use App\Models\Pharmacy;
use App\Models\User;

class PharmacyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isOwner();
    }

    public function view(User $user, Pharmacy $pharmacy): bool
    {
        return $user->isAdmin() || ($user->isStaff() && (int) $user->pharmacy_id === (int) $pharmacy->id);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /** Owner edits own pharmacy profile (hours, public listing…). */
    public function update(User $user, Pharmacy $pharmacy): bool
    {
        return $user->isAdmin() || ($user->isOwner() && (int) $user->pharmacy_id === (int) $pharmacy->id);
    }

    public function delete(User $user, Pharmacy $pharmacy): bool
    {
        return $user->isAdmin();
    }
}
