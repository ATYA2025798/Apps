<?php

namespace App\Actions\Tickets;

use App\Exceptions\BusinessRuleException;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Spec §3: the lock code is shown only to the assigned technician, only after pressing "show",
 * and every reveal is written to the activity log (who, when, which ticket — never the code itself).
 */
class RevealLockCode
{
    public function handle(Ticket $ticket, User $by): string
    {
        if (! $by->isTechnician() || $ticket->technician_id !== $by->id || ! $by->is_active) {
            activity('lock_code')->performedOn($ticket)->causedBy($by)->event('reveal_denied')->log('lock code reveal denied');
            throw new AuthorizationException(__('siyanati.errors.lock_not_yours'));
        }
        if (! $ticket->hasLockCode()) {
            throw new BusinessRuleException(__('siyanati.errors.no_lock_code'), 'lock_code');
        }
        activity('lock_code')->performedOn($ticket)->causedBy($by)->event('revealed')
            ->withProperties(['ticket' => $ticket->number, 'ip' => request()?->ip()])
            ->log('lock code revealed');

        return (string) $ticket->lock_code;
    }
}
