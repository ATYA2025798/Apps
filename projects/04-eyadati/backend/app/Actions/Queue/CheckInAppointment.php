<?php

namespace App\Actions\Queue;

use App\Enums\AppointmentStatus;
use App\Enums\TicketKind;
use App\Enums\TicketStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Appointment;
use App\Models\QueueTicket;
use App\Support\Clock;

/** Spec §3: an appointment holder enters the queue when they check in at reception. */
class CheckInAppointment extends QueueMutation
{
    public function handle(Appointment $appointment): QueueTicket
    {
        $ticket = $this->transaction(function () use ($appointment) {
            $doctor = $this->lockDoctor($appointment->doctor_id);
            $appointment = Appointment::query()->whereKey($appointment->id)->lockForUpdate()->firstOrFail();

            if ($existing = QueueTicket::query()->where('appointment_id', $appointment->id)->first()) {
                return $existing; // idempotent
            }
            if ($appointment->status !== AppointmentStatus::Booked) {
                throw new BusinessRuleException(__('eyadati.errors.not_checkinable'), 'appointment');
            }
            if ($appointment->date->toDateString() !== Clock::today()) {
                throw new BusinessRuleException(__('eyadati.errors.not_today'), 'appointment');
            }

            $ticket = QueueTicket::query()->create([
                'clinic_id' => $appointment->clinic_id,
                'doctor_id' => $doctor->id,
                'date' => $appointment->date->toDateString(),
                'number' => NextTicketNumber::for($doctor->id, $appointment->date->toDateString()),
                'appointment_id' => $appointment->id,
                'patient_id' => $appointment->patient_id,
                'kind' => TicketKind::Appointment,
                'status' => TicketStatus::Waiting,
                'checked_in_at' => now(),
            ]);
            $appointment->update(['status' => AppointmentStatus::CheckedIn]);

            return $ticket;
        });

        $this->changed($ticket->doctor, $ticket->date->toDateString());

        return $ticket;
    }
}
