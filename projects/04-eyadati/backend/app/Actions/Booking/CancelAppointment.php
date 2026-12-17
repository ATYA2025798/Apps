<?php

namespace App\Actions\Booking;

use App\Enums\AppointmentStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Appointment;

/** Cancel a booked (not yet checked-in) appointment and free its slot. */
class CancelAppointment
{
    public function handle(Appointment $appointment, ?string $reason = null): Appointment
    {
        if ($appointment->status !== AppointmentStatus::Booked) {
            throw new BusinessRuleException(__('eyadati.errors.not_cancellable'), 'appointment');
        }
        $appointment->update([
            'status' => AppointmentStatus::Cancelled,
            'slot_key' => null,
            'cancelled_at' => now(),
            'cancel_reason' => $reason,
        ]);

        return $appointment;
    }
}
