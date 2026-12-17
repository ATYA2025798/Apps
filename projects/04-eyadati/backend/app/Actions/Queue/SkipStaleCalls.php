<?php

namespace App\Actions\Queue;

use App\Enums\AppointmentStatus;
use App\Enums\TicketStatus;
use App\Models\Clinic;
use App\Models\QueueTicket;

/** Spec §3: a called patient who has not come in after N minutes (default 10) is skipped. Runs every minute. */
class SkipStaleCalls extends QueueMutation
{
    public function handle(): int
    {
        $skipped = 0;
        $tickets = QueueTicket::query()->where('status', TicketStatus::Called)->with('clinic', 'doctor')->get();
        foreach ($tickets as $ticket) {
            $limit = $ticket->clinic?->no_show_minutes ?? 10;
            if ($ticket->called_at && $ticket->called_at->addMinutes($limit)->lessThanOrEqualTo(now())) {
                $this->transaction(function () use ($ticket) {
                    $t = $this->lockTicket($ticket);
                    if ($t->status === TicketStatus::Called) {
                        $t->update(['status' => TicketStatus::Skipped, 'skipped_at' => now()]);
                        $t->appointment?->update(['status' => AppointmentStatus::NoShow]);
                    }
                });
                $this->changed($ticket->doctor, $ticket->date->toDateString());
                $skipped++;
            }
        }

        return $skipped;
    }
}
