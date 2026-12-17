<?php

namespace App\Policies;

use App\Models\ScheduleException;
use App\Models\User;

class ScheduleExceptionPolicy
{
    use ClinicScope;

    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function view(User $user, ScheduleException $e): bool
    {
        return $this->staff($user, $e->doctor?->clinic_id) || $this->ownDoctor($user, $e->doctor_id);
    }

    public function create(User $user): bool
    {
        return $user->isStaff();
    }

    public function update(User $user, ScheduleException $e): bool
    {
        return $this->staff($user, $e->doctor?->clinic_id);
    }

    public function delete(User $user, ScheduleException $e): bool
    {
        return $this->staff($user, $e->doctor?->clinic_id);
    }
}
