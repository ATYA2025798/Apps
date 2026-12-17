<?php

namespace App\Actions\Bookings;

use App\Enums\BookingStatus;
use App\Models\Booking;

/** Spec §3: once a session has started, bookings still "booked" become no_show (trainer may correct to attended). */
class MarkNoShows
{
    public function handle(): int
    {
        return Booking::query()
            ->where('status', BookingStatus::Booked->value)
            ->whereHas('session', fn ($q) => $q->where('starts_at', '<=', now()))
            ->update(['status' => BookingStatus::NoShow->value, 'updated_at' => now()]);
    }
}
