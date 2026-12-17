<?php

namespace App\Policies;

use App\Models\Patient;
use App\Models\User;

class PatientPolicy
{
    use ClinicScope;

    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function view(User $user, Patient $patient): bool
    {
        return $this->staff($user, $patient->clinic_id) || ($user->isPatient() && $patient->user_id === $user->id);
    }

    public function create(User $user): bool
    {
        return $user->isStaff();
    }

    public function update(User $user, Patient $patient): bool
    {
        return $this->staff($user, $patient->clinic_id);
    }

    public function delete(User $user, Patient $patient): bool
    {
        return $this->admin($user, $patient->clinic_id);
    }
}
