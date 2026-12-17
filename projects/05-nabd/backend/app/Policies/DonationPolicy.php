<?php

namespace App\Policies;

use App\Models\Donation;
use App\Models\User;

class DonationPolicy
{
    use HospitalScope;

    public function viewAny(User $user): bool
    {
        return $this->dashboard($user);
    }

    public function view(User $user, Donation $donation): bool
    {
        return $this->adminOrStaffOf($user, $donation->hospital_id)
            || ($user->isDonor() && $donation->donor?->user_id === $user->id);
    }

    /** Walk-in donations recorded by a verified hospital (or the admin). */
    public function create(User $user): bool
    {
        return $this->admin($user) || ($this->dashboard($user) && (bool) $user->hospital?->isVerified());
    }

    public function update(User $user, Donation $donation): bool
    {
        return false;
    }

    public function delete(User $user, Donation $donation): bool
    {
        return $this->admin($user);
    }
}
