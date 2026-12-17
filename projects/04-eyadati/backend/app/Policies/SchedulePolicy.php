<?php

namespace App\Policies;

use App\Models\Schedule;
use App\Models\User;

class SchedulePolicy
{
    use ClinicScope;

    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function view(User $user, Schedule $schedule): bool
    {
        return $this->staff($user, $schedule->doctor?->clinic_id) || $this->ownDoctor($user, $schedule->doctor_id);
    }

    public function create(User $user): bool
    {
        return $user->isClinicAdmin();
    }

    public function update(User $user, Schedule $schedule): bool
    {
        return $this->admin($user, $schedule->doctor?->clinic_id);
    }

    public function delete(User $user, Schedule $schedule): bool
    {
        return $this->admin($user, $schedule->doctor?->clinic_id);
    }
}
