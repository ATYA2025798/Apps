<?php

namespace App\Actions\Classes;

use App\Enums\BookingStatus;
use App\Models\ClassSession;
use App\Models\GymClass;
use App\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * After a weekly class is edited, bring its upcoming sessions in line with the new schedule before new ones
 * are generated (otherwise the old sessions stay at the old time next to freshly generated ones):
 * - same weekday → the session moves to the new time/duration on the same date (bookings follow it);
 * - weekday changed → an unbooked session is removed; a session that still has live bookings is kept as is
 *   (the reception can cancel it from the weekly schedule, which refunds the credits);
 * - capacity follows the class but never drops below the seats already taken.
 */
class RescheduleSessions
{
    public function handle(GymClass $class): int
    {
        $changed = 0;
        $sessions = ClassSession::query()->where('gym_class_id', $class->id)->where('is_cancelled', false)
            ->where('starts_at', '>', now())->orderBy('starts_at')->get();

        DB::transaction(function () use ($class, $sessions, &$changed) {
            foreach ($sessions as $session) {
                $local = Clock::local($session->starts_at);
                $live = $session->bookings()->where('status', '!=', BookingStatus::Cancelled->value)->count();

                $start = CarbonImmutable::parse($local->toDateString().' '.$class->start_time, Clock::TZ)->utc();
                $taken = $local->dayOfWeek === $class->weekday && ClassSession::query()->where('gym_class_id', $class->id)
                    ->whereKeyNot($session->id)->where('starts_at', $start)->exists();

                // Old weekday, or a leftover duplicate of a slot that already exists at the new time.
                if ($local->dayOfWeek !== $class->weekday || $taken) {
                    if ($live === 0) {
                        $session->bookings()->exists()
                            ? $session->update(['is_cancelled' => true])
                            : $session->delete();
                        $changed++;
                    }

                    continue;
                }
                $session->fill([
                    'starts_at' => $start,
                    'ends_at' => $start->addMinutes($class->duration_minutes),
                    'capacity' => max($class->capacity, $live),
                ]);
                if ($session->isDirty()) {
                    $session->save();
                    $changed++;
                }
            }
        });

        return $changed;
    }
}
