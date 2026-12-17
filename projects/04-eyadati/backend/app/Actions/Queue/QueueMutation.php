<?php

namespace App\Actions\Queue;

use App\Domain\Queue\QueueSnapshot;
use App\Events\QueueChanged;
use App\Exceptions\BusinessRuleException;
use App\Models\Doctor;
use App\Models\QueueTicket;
use App\Notifications\TurnApproaching;
use App\Support\Clock;
use Illuminate\Support\Facades\DB;

/** Shared plumbing for every queue change: row locks, broadcast, "3 before you" alerts. */
abstract class QueueMutation
{
    public const APPROACHING_AT = 3;

    /** Serialise changes to one doctor's queue (row lock on the doctor; no-op on SQLite, which is single-writer). */
    protected function lockDoctor(int $doctorId): Doctor
    {
        return Doctor::query()->whereKey($doctorId)->lockForUpdate()->firstOrFail();
    }

    /** Lock + re-read a ticket inside the transaction. */
    protected function lockTicket(QueueTicket $ticket): QueueTicket
    {
        $this->lockDoctor($ticket->doctor_id);

        return QueueTicket::query()->whereKey($ticket->id)->lockForUpdate()->firstOrFail();
    }

    protected function ensureToday(QueueTicket $ticket): void
    {
        if ($ticket->date->toDateString() !== Clock::today()) {
            throw new BusinessRuleException(__('eyadati.errors.not_today'), 'ticket');
        }
    }

    /** @template T @param callable(): T $fn @return T */
    protected function transaction(callable $fn): mixed
    {
        return DB::transaction($fn, 3);
    }

    /** Broadcast the new state and alert patients who now have ≤ 3 people before them. */
    protected function changed(Doctor $doctor, string $date, ?QueueTicket $called = null): void
    {
        $doctor->loadMissing('clinic');
        QueueChanged::dispatch($doctor, $date, $called);
        if ($date !== Clock::today()) {
            return;
        }
        $snapshot = QueueSnapshot::build($doctor, $date);
        foreach ($snapshot->waiting as $ticket) {
            $ahead = $snapshot->aheadOf($ticket);
            if ($ahead === null || $ahead > self::APPROACHING_AT) {
                break;
            }
            $user = $ticket->patient?->user;
            if ($ticket->approaching_notified_at === null && $user !== null) {
                $user->notify(new TurnApproaching($ticket, $ahead, $snapshot->etaMinutes($ticket) ?? 0));
                $ticket->forceFill(['approaching_notified_at' => now()])->saveQuietly();
            }
        }
    }
}
