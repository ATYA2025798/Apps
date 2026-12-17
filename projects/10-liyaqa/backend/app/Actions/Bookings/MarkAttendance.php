<?php

namespace App\Actions\Bookings;

use App\Enums\BookingStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\User;
use App\Support\Clock;
use Illuminate\Support\Facades\DB;

/** Trainer marks attended / no-show for his session, from 30 minutes before start until the end of that day. */
class MarkAttendance
{
    /**
     * @param  list<array{booking_id: int, attended: bool}>  $marks
     * @return list<Booking>
     */
    public function handle(ClassSession $session, User $trainerUser, array $marks): array
    {
        if ($session->gymClass?->trainer?->user_id !== $trainerUser->id && ! $trainerUser->isAdmin()) {
            throw new BusinessRuleException(__('liyaqa.errors.not_your_session'), 'session');
        }
        if (now()->lt($session->starts_at->copy()->subMinutes(30)) || Clock::today() > Clock::today($session->starts_at)) {
            throw new BusinessRuleException(__('liyaqa.errors.attendance_window'), 'session');
        }

        return DB::transaction(function () use ($session, $trainerUser, $marks) {
            $out = [];
            foreach ($marks as $mark) {
                $booking = $session->bookings()->whereKey($mark['booking_id'])->first();
                if (! $booking || $booking->status === BookingStatus::Cancelled) {
                    throw new BusinessRuleException(__('liyaqa.errors.booking_not_in_session'), 'marks');
                }
                $booking->update([
                    'status' => $mark['attended'] ? BookingStatus::Attended : BookingStatus::NoShow,
                    'marked_by' => $trainerUser->id,
                ]);
                $out[] = $booking;
            }

            return $out;
        });
    }
}
