<?php

namespace App\Policies;

use App\Models\User;

/** Helpers shared by the policies: admins see everything, hospital staff only their own hospital. */
trait HospitalScope
{
    protected function admin(User $user): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    protected function staffOf(User $user, ?int $hospitalId): bool
    {
        return $user->is_active && $user->isHospitalStaff() && $user->hospital_id !== null && $user->hospital_id === $hospitalId;
    }

    protected function dashboard(User $user): bool
    {
        return $this->admin($user) || ($user->is_active && $user->isHospitalStaff() && $user->hospital_id !== null);
    }

    protected function adminOrStaffOf(User $user, ?int $hospitalId): bool
    {
        return $this->admin($user) || $this->staffOf($user, $hospitalId);
    }
}
