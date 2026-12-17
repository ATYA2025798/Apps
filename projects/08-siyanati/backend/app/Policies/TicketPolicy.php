<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;

/** Front desk: every ticket. Technician: only tickets assigned to him. Lock code: assigned technician only. */
class TicketPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && ($user->isFrontDesk() || $user->isTechnician());
    }

    public function view(User $user, Ticket $ticket): bool
    {
        return $user->is_active && ($user->isFrontDesk() || $this->assigned($user, $ticket));
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->isFrontDesk();
    }

    /** Intake data, assignment, priority, due date. */
    public function update(User $user, Ticket $ticket): bool
    {
        return $user->is_active && $user->isFrontDesk() && $ticket->status->isOpen();
    }

    /** Status, photos, parts, quote — the work itself. */
    public function work(User $user, Ticket $ticket): bool
    {
        return $user->is_active && ($user->isFrontDesk() || $this->assigned($user, $ticket));
    }

    public function bill(User $user, Ticket $ticket): bool
    {
        return $user->is_active && $user->isFrontDesk();
    }

    public function revealLock(User $user, Ticket $ticket): bool
    {
        return $user->is_active && $this->assigned($user, $ticket) && $ticket->status->isOpen();
    }

    public function delete(User $user, Ticket $ticket): bool
    {
        return $user->is_active && $user->isOwner();
    }

    public function deleteAny(User $user): bool
    {
        return $user->is_active && $user->isOwner();
    }

    private function assigned(User $user, Ticket $ticket): bool
    {
        return $user->isTechnician() && $ticket->technician_id === $user->id;
    }
}
