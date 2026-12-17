<?php

namespace App\Actions\Bookings;

use App\Enums\BookingStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Booking;
use App\Models\Setting;

/**
 * Cancellation (spec §3): allowed until the session starts; the class credit is returned only when
 * cancelled at least `cancel_refund_hours` (default 2) before the start. Repeating it is a no-op.
 */
class CancelBooking
{
    public function handle(Booking $booking): Booking
    {
        if ($booking->status === BookingStatus::Cancelled) {
            return $booking;
        }
        if ($booking->status !== BookingStatus::Booked) {
            throw new BusinessRuleException(__('liyaqa.errors.booking_not_cancellable'), 'booking');
        }
        $startsAt = $booking->session->starts_at;
        if ($startsAt->lte(now())) {
            throw new BusinessRuleException(__('liyaqa.errors.session_started'), 'booking');
        }
        $hours = (int) (Setting::get('cancel_refund_hours') ?? 2);

        $booking->update([
            'status' => BookingStatus::Cancelled,
            'cancelled_at' => now(),
            'credit_refunded' => now()->lte($startsAt->copy()->subHours($hours)),
        ]);

        return $booking;
    }
}
