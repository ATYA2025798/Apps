<?php

namespace App\Policies;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class AppointmentPolicy
{
    use ClinicScope;

    public function viewAny(User $user): bool
    {
        return $user->isStaff() || $user->isDoctor();
    }

    public function view(User $user, Appointment $a): bool
    {
        return $this->staff($user, $a->clinic_id) || $this->ownDoctor($user, $a->doctor_id) || $this->owns($user, $a);
    }

    public function create(User $user): bool
    {
        return $user->isStaff();
    }

    /** Check in, remind, reschedule — front office of the clinic. */
    public function update(User $user, Appointment $a): bool
    {
        return $this->staff($user, $a->clinic_id);
    }

    /** Reception, or the patient who owns it, while it is still only booked. */
    public function cancel(User $user, Appointment $a): Response
    {
        if (! $this->staff($user, $a->clinic_id) && ! $this->owns($user, $a)) {
            return Response::deny();
        }

        // Localised reason (the app shows it as is), not Laravel's English "This action is unauthorized."
        return $a->status === AppointmentStatus::Booked ? Response::allow() : Response::deny(__('eyadati.errors.not_cancellable'));
    }

    public function delete(User $user, Appointment $a): bool
    {
        return $this->admin($user, $a->clinic_id);
    }

    private function owns(User $user, Appointment $a): bool
    {
        return $user->is_active && $user->isPatient() && $a->patient?->user_id === $user->id;
    }
}
