<?php

namespace App\Actions\Queue;

use App\Enums\AppointmentStatus;
use App\Enums\TicketStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\QueueTicket;

/** End the current visit without calling anyone (e.g. the last patient of the day). */
class FinishVisit extends QueueMutation
{
    public function handle(QueueTicket $ticket): QueueTicket
    {
        $ticket = $this->transaction(function () use ($ticket) {
            $ticket = $this->lockTicket($ticket);
            if ($ticket->status !== TicketStatus::Serving) {
                throw new BusinessRuleException(__('eyadati.errors.bad_transition'), 'ticket');
            }

            return self::finish($ticket);
        });
        $this->changed($ticket->doctor, $ticket->date->toDateString());

        return $ticket;
    }

    public static function finish(QueueTicket $ticket): QueueTicket
    {
        $ticket->update(['status' => TicketStatus::Done, 'done_at' => now()]);
        $ticket->appointment?->update(['status' => AppointmentStatus::Done]);

        return $ticket;
    }
}
