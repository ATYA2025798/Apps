<?php

namespace App\Console\Commands;

use App\Actions\Queue\SkipStaleCalls;
use App\Enums\AppointmentStatus;
use App\Enums\TicketStatus;
use App\Models\Appointment;
use App\Models\QueueTicket;
use App\Support\Clock;
use Illuminate\Console\Command;

/** Every minute: skip called patients who never came in (spec §3) and close out past days' unattended bookings. */
class Housekeeping extends Command
{
    protected $signature = 'eyadati:housekeeping';

    protected $description = 'Skip stale called tickets and mark past unattended appointments as no-show';

    public function handle(SkipStaleCalls $skip): int
    {
        $skipped = $skip->handle();
        $noShows = Appointment::query()
            ->where('date', '<', Clock::today())
            ->where('status', AppointmentStatus::Booked)
            ->update(['status' => AppointmentStatus::NoShow, 'updated_at' => now()]);
        $this->closePastQueues();
        $this->info("skipped={$skipped} no_show={$noShows}");

        return self::SUCCESS;
    }

    /**
     * The clinic closed with people still in the queue. The visit in progress ended; whoever came and was never
     * seen did not miss his appointment, so he is not counted as a no-show.
     */
    private function closePastQueues(): void
    {
        $tickets = QueueTicket::query()->where('date', '<', Clock::today())
            ->whereIn('status', [TicketStatus::Waiting, TicketStatus::Serving])->with('appointment')->get();
        foreach ($tickets as $t) {
            if ($t->status === TicketStatus::Serving) {
                $t->update(['status' => TicketStatus::Done]); // no done_at: the real length is unknown, keep it out of the average
                $t->appointment?->update(['status' => AppointmentStatus::Done]);
            } else {
                $t->update(['status' => TicketStatus::Skipped, 'skipped_at' => now()]);
                $t->appointment?->update(['status' => AppointmentStatus::Cancelled, 'cancelled_at' => now(), 'cancel_reason' => __('eyadati.not_seen', [], 'ar')]);
            }
        }
    }
}
