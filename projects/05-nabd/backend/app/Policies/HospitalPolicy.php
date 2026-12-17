<?php

namespace App\Policies;

use App\Models\Hospital;
use App\Models\User;

class HospitalPolicy
{
    use HospitalScope;

    public function viewAny(User $user): bool
    {
        return $this->dashboard($user);
    }

    public function view(User $user, Hospital $hospital): bool
    {
        return $this->adminOrStaffOf($user, $hospital->id);
    }

    public function create(User $user): bool
    {
        return $this->admin($user);
    }

    /** Staff may keep their own hospital's contact details current; verification stays with the admin. */
    public function update(User $user, Hospital $hospital): bool
    {
        return $this->adminOrStaffOf($user, $hospital->id);
    }

    public function verify(User $user, Hospital $hospital): bool
    {
        return $this->admin($user);
    }

    public function delete(User $user, Hospital $hospital): bool
    {
        return $this->admin($user) && ! $hospital->requests()->exists();
    }
}
