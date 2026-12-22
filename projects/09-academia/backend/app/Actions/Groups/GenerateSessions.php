<?php

namespace App\Actions\Groups;

use App\Domain\Schedule\ScheduleExpander;
use App\Enums\SessionStatus;
use App\Models\Group;
use App\Models\GroupSession;
use App\Support\Clock;
use Illuminate\Support\Facades\DB;

/**
 * Sessions are generated automatically from the group schedule (spec §2).
 * Re-running is safe: existing sessions on schedule dates are kept (topic, attendance),
 * once a session was held, a new schedule only counts from today: past days are neither added nor removed,
 * scheduled sessions that no longer match the schedule and have no attendance are removed,
 * and sessions are renumbered in date order.
 */
class GenerateSessions
{
    /** @return int number of sessions after generation */
    public function handle(Group $group): int
    {
        return DB::transaction(function () use ($group) {
            $dates = ScheduleExpander::dates($group->start_date->toDateString(), $group->end_date->toDateString(), $group->days ?? []);
            $start = substr((string) $group->start_time, 0, 5).':00';
            $end = substr((string) $group->end_time, 0, 5).':00';

            $existing = $group->sessions()->withCount('attendances')->get();
            $started = $existing->contains(fn (GroupSession $s) => $s->attendances_count > 0 || in_array($s->status, [SessionStatus::Open, SessionStatus::Closed], true));
            $from = $started ? Clock::today() : '0000-00-00';
            foreach ($existing as $session) {
                $onSchedule = in_array($session->date->toDateString(), $dates, true);
                if (! $onSchedule && $session->status === SessionStatus::Scheduled && $session->attendances_count === 0 && $session->date->toDateString() >= $from) {
                    $session->delete();
                }
            }
            $keptDates = $group->sessions()->get()->map(fn ($s) => $s->date->toDateString())->all();
            foreach ($dates as $date) {
                if (! in_array($date, $keptDates, true) && $date >= $from) {
                    GroupSession::create([
                        'group_id' => $group->id, 'number' => 0, 'date' => $date,
                        'start_time' => $start, 'end_time' => $end, 'status' => SessionStatus::Scheduled,
                    ]);
                }
            }
            // Scheduled sessions follow the group's current time slot.
            $group->sessions()->where('status', SessionStatus::Scheduled->value)->whereDate('date', '>=', $from)->update(['start_time' => $start, 'end_time' => $end]);

            $n = 0;
            foreach ($group->sessions()->get() as $session) {
                $session->update(['number' => ++$n]);
            }

            return $n;
        });
    }
}
