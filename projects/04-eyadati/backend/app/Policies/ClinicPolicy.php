<?php

namespace App\Policies;

use App\Models\Clinic;
use App\Models\User;

class ClinicPolicy
{
    use ClinicScope;

    public function viewAny(User $user): bool
    {
        return $user->isClinicAdmin();
    }

    public function view(User $user, Clinic $clinic): bool
    {
        return $this->sameClinic($user, $clinic->id);
    }

    public function create(User $user): bool
    {
        return false; // one clinic per installation, created by the installer/seeder
    }

    public function update(User $user, Clinic $clinic): bool
    {
        return $this->admin($user, $clinic->id);
    }

    public function delete(User $user, Clinic $clinic): bool
    {
        return false;
    }
}
