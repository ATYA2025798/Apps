<?php

namespace App\Policies;

use App\Models\User;

/** Helpers shared by the policies: everything is scoped to the user's clinic. */
trait ClinicScope
{
    protected function sameClinic(User $user, ?int $clinicId): bool
    {
        return $user->is_active && $user->clinic_id !== null && $user->clinic_id === $clinicId;
    }

    protected function admin(User $user, ?int $clinicId): bool
    {
        return $user->isClinicAdmin() && $this->sameClinic($user, $clinicId);
    }

    protected function staff(User $user, ?int $clinicId): bool
    {
        return $user->isStaff() && $this->sameClinic($user, $clinicId);
    }

    protected function ownDoctor(User $user, ?int $doctorId): bool
    {
        return $user->is_active && $user->isDoctor() && $doctorId !== null && $user->doctor?->id === $doctorId;
    }
}
