<?php

namespace App\Actions\Queue;

use App\Actions\Booking\ResolvePatient;
use App\Domain\Booking\SlotFinder;
use App\Enums\AppointmentStatus;
use App\Enums\TicketKind;
use App\Enums\TicketStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Appointment;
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
            $visitor = $patient ? ResolvePatient::visitorName($patient, $data['name'] ?? null) : null;
            if ($patient) {
                $this->refuseSecondPlace($doctor, $patient->id, $visitor, $date);
            }

            return QueueTicket::query()->create([
                'clinic_id' => $doctor->clinic_id,
                'doctor_id' => $doctor->id,
                'date' => $date,
                'number' => NextTicketNumber::for($doctor->id, $date),
                'patient_id' => $patient?->id,
                'visitor_name' => $visitor,
                'kind' => TicketKind::WalkIn,
                'status' => TicketStatus::Waiting,
                'checked_in_at' => now(),
            ]);
        });

        $this->changed($ticket->doctor, $date);

        return $ticket;
    }

    /** A double tap, or a booked patient added as a walk-in, would give one person two places and a false no-show. */
    private function refuseSecondPlace(Doctor $doctor, int $patientId, ?string $visitor, string $date): void
    {
        $open = QueueTicket::query()->forDay($doctor->id, $date)->where('patient_id', $patientId)->with(['appointment', 'patient'])
            ->whereIn('status', [TicketStatus::Waiting, TicketStatus::Called, TicketStatus::Serving])->get()
            ->first(fn (QueueTicket $t) => ($t->visitor_name ?? $t->appointment?->visitor_name) === $visitor);
        if ($open) {
            throw new BusinessRuleException(__('eyadati.errors.already_in_queue', ['number' => $open->number]), 'phone');
        }

        $booked = Appointment::query()->where('doctor_id', $doctor->id)->where('patient_id', $patientId)->where('date', $date)
            ->where('status', AppointmentStatus::Booked)->where('visitor_name', $visitor)->first();
        if ($booked) {
            throw new BusinessRuleException(__('eyadati.errors.has_appointment', ['time' => $booked->time]), 'phone');
        }
    }
}
