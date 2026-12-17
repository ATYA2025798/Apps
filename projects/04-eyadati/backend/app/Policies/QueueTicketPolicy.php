<?php

namespace App\Policies;

use App\Models\QueueTicket;
use App\Models\User;

class QueueTicketPolicy
{
    use ClinicScope;

    public function viewAny(User $user): bool
    {
        return $user->isStaff() || $user->isDoctor();
    }

    public function view(User $user, QueueTicket $t): bool
    {
        return $this->operate($user, $t) || ($user->isPatient() && $t->patient?->user_id === $user->id);
    }

    /** Call / start / skip / recall / restore / promote. */
    public function operate(User $user, QueueTicket $t): bool
    {
        return $this->staff($user, $t->clinic_id) || $this->ownDoctor($user, $t->doctor_id);
    }

    public function create(User $user): bool
    {
        return $user->isStaff();
    }

    public function update(User $user, QueueTicket $t): bool
    {
        return $this->operate($user, $t);
    }

    public function delete(User $user, QueueTicket $t): bool
    {
        return false; // tickets are history; skip instead
    }
}
