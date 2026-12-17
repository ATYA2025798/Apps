<?php

namespace App\Actions\Queue;

use App\Enums\AppointmentStatus;
use App\Enums\TicketStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\QueueTicket;

/**
 * Single-ticket moves used by the queue board and the doctor screen:
 *  start   called  → serving   (patient entered; visit timer starts)
 *  skip    called|waiting → skipped (no-show; appointment → no_show)
 *  restore skipped → waiting, promoted to the front ("إمكانية الإرجاع")
 *  promote waiting → stays waiting, goes first ("تقديم للدور التالي")
 *  recall  called  → called again (re-announced; resets the no-show timer)
 */
class TicketTransition extends QueueMutation
{
    public function start(QueueTicket $ticket): QueueTicket
    {
        return $this->apply($ticket, [TicketStatus::Called], function (QueueTicket $t) {
            $t->update(['status' => TicketStatus::Serving, 'served_at' => now()]);
            $t->appointment?->update(['status' => AppointmentStatus::InProgress]);
        });
    }

    public function skip(QueueTicket $ticket): QueueTicket
    {
        return $this->apply($ticket, [TicketStatus::Called, TicketStatus::Waiting], function (QueueTicket $t) {
            $t->update(['status' => TicketStatus::Skipped, 'skipped_at' => now()]);
            $t->appointment?->update(['status' => AppointmentStatus::NoShow]);
        });
    }

    public function restore(QueueTicket $ticket): QueueTicket
    {
        return $this->apply($ticket, [TicketStatus::Skipped], function (QueueTicket $t) {
            $t->update(['status' => TicketStatus::Waiting, 'skipped_at' => null, 'called_at' => null, 'promoted_at' => now()]);
            $t->appointment?->update(['status' => AppointmentStatus::CheckedIn]);
        });
    }

    public function promote(QueueTicket $ticket): QueueTicket
    {
        return $this->apply($ticket, [TicketStatus::Waiting], fn (QueueTicket $t) => $t->update(['promoted_at' => now()]));
    }

    public function recall(QueueTicket $ticket): QueueTicket
    {
        return $this->apply($ticket, [TicketStatus::Called], fn (QueueTicket $t) => $t->update([
            'called_at' => now(), 'recalls' => $t->recalls + 1,
        ]), announce: true);
    }

    /** @param list<TicketStatus> $from */
    private function apply(QueueTicket $ticket, array $from, callable $change, bool $announce = false): QueueTicket
    {
        $ticket = $this->transaction(function () use ($ticket, $from, $change) {
            $ticket = $this->lockTicket($ticket);
            $this->ensureToday($ticket);
            if (! in_array($ticket->status, $from, true)) {
                throw new BusinessRuleException(__('eyadati.errors.bad_transition'), 'ticket');
            }
            $change($ticket);

            return $ticket->refresh();
        });
        $this->changed($ticket->doctor, $ticket->date->toDateString(), $announce ? $ticket : null);

        return $ticket;
    }
}
