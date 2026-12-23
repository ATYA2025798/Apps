<?php

namespace App\Console\Commands;

use App\Enums\EnrollmentStatus;
use App\Enums\GroupStatus;
use App\Enums\SessionStatus;
use App\Models\GroupSession;
use App\Models\Installment;
use App\Models\User;
use App\Notifications\InstallmentDue;
use App\Notifications\SessionPush;
use App\Notifications\StudentPush;
use App\Push\FcmClient;
use App\Support\Clock;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/** Runs every minute. It looks at a window, not at one exact minute, so a missed run loses nothing. */
class SendReminders extends Command
{
    /** Installment reminders go out between these hours (Asia/Gaza), never at night. */
    private const DAY_STARTS = '10:00';

    private const DAY_ENDS = '20:00';

    protected $signature = 'reminders:send';

    protected $description = 'Ring students about a session within the hour and an installment due today or tomorrow';

    public function handle(): int
    {
        if (FcmClient::enabled()) { // otherwise nothing may be marked as sent
            $this->sessions();
            $this->installments();
        }

        return self::SUCCESS;
    }

    private function sessions(): void
    {
        $limit = Clock::now()->addHour();
        GroupSession::query()
            // A trainer may open the session early: students on their way still need the reminder.
            ->whereIn('status', [SessionStatus::Scheduled->value, SessionStatus::Open->value])
            ->whereDate('date', '>=', Clock::today())->whereDate('date', '<=', $limit->toDateString())
            ->whereHas('group', fn (Builder $g) => $g->whereNull('deleted_at')->where('status', '!=', GroupStatus::Finished->value))
            ->with('group.course')->get()
            ->filter(fn (GroupSession $s) => $s->startsAt()->isFuture() && $s->startsAt()->lte($limit))
            ->each(function (GroupSession $s): void {
                User::query()->attendingGroup($s->group_id)->has('pushDevices')
                    ->whereDoesntHave('student.attendances', fn (Builder $a) => $a->where('group_session_id', $s->id))
                    ->get()->each(fn (User $user) => $this->remind($user, 'session-'.$s->id.'-'.$s->startsAt()->getTimestamp(), new SessionPush($s, SessionPush::SOON)));
            });
    }

    private function installments(): void
    {
        $today = Clock::today();
        $ends = Clock::at($today, self::DAY_ENDS);
        if (now()->lt(Clock::at($today, self::DAY_STARTS)) || now()->gte($ends)) {
            return;
        }
        Installment::query()->unpaid()
            ->whereDate('due_date', '>=', $today)->whereDate('due_date', '<=', Clock::now()->addDay()->toDateString())
            // Someone who enrolled today was told at the desk.
            ->where('created_at', '<', Clock::at($today, '00:00'))
            ->whereHas('enrollment', fn (Builder $e) => $e->whereNull('deleted_at')->where('status', '!=', EnrollmentStatus::Dropped->value))
            ->with(['enrollment.group.course', 'enrollment.student.user' => fn ($u) => $u->where('is_active', true)->has('pushDevices')])->get()
            ->each(function (Installment $i) use ($ends): void {
                $student = $i->enrollment->student;
                if ($student->user !== null && ! $student->trashed()) {
                    $this->remind($student->user, 'installment-'.$i->id.'-'.$i->due_date->toDateString(), new InstallmentDue($i, $ends));
                }
            });
    }

    /** Whoever writes the row sends; a second run finds it there. A new time is a new row. One failure must not silence the other students. */
    private function remind(User $user, string $item, StudentPush $push): void
    {
        if (DB::table('push_reminders')->insertOrIgnore(['user_id' => $user->id, 'item' => $item, 'sent_at' => now()]) === 1) {
            rescue(fn () => $user->notify($push));
        }
    }
}
