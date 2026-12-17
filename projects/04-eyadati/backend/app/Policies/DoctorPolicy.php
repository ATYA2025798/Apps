<?php

namespace App\Policies;

use App\Models\Doctor;
use App\Models\User;

class DoctorPolicy
{
    use ClinicScope;

    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function view(User $user, Doctor $doctor): bool
    {
        return $this->staff($user, $doctor->clinic_id) || $this->ownDoctor($user, $doctor->id);
    }

    public function create(User $user): bool
    {
        return $user->isClinicAdmin();
    }

    public function update(User $user, Doctor $doctor): bool
    {
        return $this->admin($user, $doctor->clinic_id);
    }

    public function delete(User $user, Doctor $doctor): bool
    {
        return $this->admin($user, $doctor->clinic_id);
    }

    /** Schedules are set by the admin; exceptions (day off / delay) also by reception. */
    public function manageSchedules(User $user, Doctor $doctor): bool
    {
        return $this->admin($user, $doctor->clinic_id);
    }

    public function manageExceptions(User $user, Doctor $doctor): bool
    {
        return $this->staff($user, $doctor->clinic_id);
    }

    /** Operate this doctor's queue: reception of the clinic or the doctor himself. */
    public function operateQueue(User $user, Doctor $doctor): bool
    {
        return $this->staff($user, $doctor->clinic_id) || $this->ownDoctor($user, $doctor->id);
    }
}
