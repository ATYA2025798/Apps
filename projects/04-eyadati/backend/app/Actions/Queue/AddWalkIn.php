<?php

namespace App\Actions\Queue;

use App\Actions\Booking\ResolvePatient;
use App\Domain\Booking\SlotFinder;
use App\Enums\TicketKind;
use App\Enums\TicketStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Doctor;
use App\Models\QueueTicket;
use App\Support\Clock;

/** A patient without an appointment joins today's queue (limited by the schedule's walk-in capacity). */
class AddWalkIn extends QueueMutation
{
    public function __construct(private SlotFinder $slots, private ResolvePatient $patients) {}

    /** @param array{name?: ?string, phone?: ?string, birth_year?: ?int} $data */
    public function handle(Doctor $doctor, array $data = []): QueueTicket
    {
        $date = Clock::today();
        $ticket = $this->transaction(function () use ($doctor, $data, $date) {
            $doctor = $this->lockDoctor($doctor->id);
            $capacity = $this->slots->walkInCapacity($doctor, $date);
            if ($capacity === 0) {
                throw new BusinessRuleException(__('eyadati.errors.doctor_not_working'), 'doctor_id');
            }
            $count = QueueTicket::query()->forDay($doctor->id, $date)->where('kind', TicketKind::WalkIn)->count();
            if ($count >= $capacity) {
                throw new BusinessRuleException(__('eyadati.errors.walk_in_full', ['capacity' => $capacity]), 'doctor_id');
            }

            $patient = ! empty($data['phone'])
                ? $this->patients->handle($doctor->clinic, $data['name'] ?? '', $data['phone'], $data['birth_year'] ?? null)
                : null;

            return QueueTicket::query()->create([
                'clinic_id' => $doctor->clinic_id,
                'doctor_id' => $doctor->id,
                'date' => $date,
                'number' => NextTicketNumber::for($doctor->id, $date),
                'patient_id' => $patient?->id,
                'kind' => TicketKind::WalkIn,
                'status' => TicketStatus::Waiting,
                'checked_in_at' => now(),
            ]);
        });

        $this->changed($ticket->doctor, $date);

        return $ticket;
    }
}
