<?php

namespace App\Actions\Queue;

use App\Domain\Queue\QueueSnapshot;
use App\Enums\AppointmentStatus;
use App\Enums\TicketStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Doctor;
use App\Models\QueueTicket;
use App\Support\Clock;

/**
 * The doctor's big "التالي" button (spec §4 POST doctor/queue/next):
 * finishes the patient being served (serving → done) and calls the next one in the merged order
 * (waiting → called). Refused while a called patient has not come in yet (start / skip / recall first).
 */
class CallNext extends QueueMutation
{
    /** @return array{finished: ?QueueTicket, called: ?QueueTicket} */
    public function handle(Doctor $doctor): array
    {
        $date = Clock::today();
        $result = $this->transaction(function () use ($doctor, $date) {
            $doctor = $this->lockDoctor($doctor->id);
            $open = QueueTicket::query()->forDay($doctor->id, $date)->whereIn('status', [TicketStatus::Called, TicketStatus::Serving])->get();

            if ($open->contains(fn (QueueTicket $t) => $t->status === TicketStatus::Called)) {
                throw new BusinessRuleException(__('eyadati.errors.already_called'), 'queue');
            }

            $finished = $open->first(fn (QueueTicket $t) => $t->status === TicketStatus::Serving);
            if ($finished) {
                FinishVisit::finish($finished);
            }

            $next = QueueSnapshot::build($doctor, $date)->next();
            if ($next) {
                $next->update(['status' => TicketStatus::Called, 'called_at' => now()]);
            }

            return ['finished' => $finished, 'called' => $next];
        });

        $this->changed($doctor, $date, $result['called']);

        return $result;
    }
}
