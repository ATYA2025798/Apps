<?php

namespace App\Policies;

use App\Models\Donor;
use App\Models\User;

class DonorPolicy
{
    use HospitalScope;

    public function viewAny(User $user): bool
    {
        return $this->dashboard($user);
    }

    public function view(User $user, Donor $donor): bool
    {
        if ($this->admin($user)) {
            return true;
        }
        if ($user->isDonor()) {
            return $donor->user_id === $user->id;
        }

        return $this->dashboard($user) && Donor::query()->visibleTo($user)->whereKey($donor->id)->exists();
    }

    /** Donors register themselves in the app. */
    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Donor $donor): bool
    {
        return $this->admin($user) || ($user->is_active && $donor->user_id === $user->id);
    }

    public function delete(User $user, Donor $donor): bool
    {
        return $this->admin($user);
    }
}
