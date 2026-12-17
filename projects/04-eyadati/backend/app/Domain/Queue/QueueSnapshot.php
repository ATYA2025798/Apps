<?php

namespace App\Domain\Queue;

use App\Enums\TicketKind;
use App\Enums\TicketStatus;
use App\Models\Doctor;
use App\Models\QueueTicket;
use App\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** The live state of one doctor's queue for one day: ordered waiting list, current ticket, estimates. */
final class QueueSnapshot
{
    /**
     * @param  Collection<int, QueueTicket>  $tickets  all tickets of the day
     * @param  list<QueueTicket>  $waiting  in serving order
     */
    private function __construct(
        public readonly Doctor $doctor,
        public readonly string $date,
        public readonly Collection $tickets,
        public readonly array $waiting,
        public readonly ?QueueTicket $current,
        public readonly int $avgVisitMinutes,
    ) {}

    public static function build(Doctor $doctor, ?string $date = null, ?CarbonImmutable $now = null): self
    {
        $date ??= Clock::today();
        $now ??= Clock::now();
        $clinic = $doctor->clinic;
        $tickets = QueueTicket::query()->forDay($doctor->id, $date)
            ->with(['appointment', 'patient'])->orderBy('number')->get();

        $avg = WaitEstimator::avgVisitMinutes($doctor);
        $waitingTickets = $tickets->where('status', TicketStatus::Waiting)->keyBy('id');
        $entries = $waitingTickets->map(fn (QueueTicket $t) => new QueueEntry(
            $t->id,
            $t->checked_in_at,
            $t->appointment ? $t->appointment->startsAt() : null,
            $t->promoted_at,
        ))->values()->all();

        $ids = QueueOrder::order(
            $entries,
            $clinic?->walk_in_every ?? 2,
            $clinic?->late_grace_minutes ?? 15,
            $avg,
            $now,
            self::appointmentsSinceWalkIn($tickets),
        );

        $current = $tickets->first(fn (QueueTicket $t) => $t->status === TicketStatus::Serving)
            ?? $tickets->first(fn (QueueTicket $t) => $t->status === TicketStatus::Called);

        return new self($doctor, $date, $tickets, array_map(fn ($id) => $waitingTickets[$id], $ids), $current, $avg);
    }

    /** Appointment patients called since the last walk-in was called today (keeps the 1-in-N rule fair across calls). */
    private static function appointmentsSinceWalkIn(Collection $tickets): int
    {
        $called = $tickets->filter(fn (QueueTicket $t) => $t->called_at !== null)->sortByDesc('called_at');
        $n = 0;
        foreach ($called as $t) {
            if ($t->kind === TicketKind::WalkIn) {
                break;
            }
            $n++;
        }

        return $n;
    }

    public function next(): ?QueueTicket
    {
        return $this->waiting[0] ?? null;
    }

    /** People before this ticket (the one being served counts as one). null when not waiting. */
    public function aheadOf(QueueTicket $ticket): ?int
    {
        foreach ($this->waiting as $i => $t) {
            if ($t->id === $ticket->id) {
                return $i + ($this->current ? 1 : 0);
            }
        }

        return null;
    }

    public function etaMinutes(QueueTicket $ticket): ?int
    {
        $ahead = $this->aheadOf($ticket);

        return $ahead === null ? null : WaitEstimator::minutesFor($ahead, $this->avgVisitMinutes);
    }

    public function doneCount(): int
    {
        return $this->tickets->where('status', TicketStatus::Done)->count();
    }

    /** Numbers only (no names): safe for the public TV display and the booking page. */
    public function toPublicArray(): array
    {
        return [
            'doctor' => ['id' => $this->doctor->id, 'name' => $this->doctor->displayName(), 'room' => $this->doctor->room],
            'date' => $this->date,
            'current' => $this->current ? [
                'number' => $this->current->number,
                'status' => $this->current->status->value,
                'called_at' => $this->current->called_at?->toIso8601String(),
                'recalls' => $this->current->recalls,
            ] : null,
            'next' => array_map(fn (QueueTicket $t) => $t->number, array_slice($this->waiting, 0, 5)),
            'waiting_count' => count($this->waiting),
            'done_count' => $this->doneCount(),
            'avg_visit_minutes' => $this->avgVisitMinutes,
        ];
    }

    /** A patient's view of their own ticket (spec §6 "تذكرتي"). */
    public function ticketView(QueueTicket $ticket): array
    {
        $ahead = $this->aheadOf($ticket);
        $total = $this->tickets->count();

        return [
            'id' => $ticket->id,
            'number' => $ticket->number,
            'status' => $ticket->status->value,
            'status_label' => $ticket->status->label(),
            'kind' => $ticket->kind->value,
            'date' => $this->date,
            'doctor' => ['id' => $this->doctor->id, 'name' => $this->doctor->displayName(), 'room' => $this->doctor->room],
            'current_number' => $this->current?->number,
            'ahead' => $ahead,
            'eta_minutes' => $ahead === null ? null : WaitEstimator::minutesFor($ahead, $this->avgVisitMinutes),
            'avg_visit_minutes' => $this->avgVisitMinutes,
            // progress: share of today's tickets already behind you (0..1)
            'progress' => $total > 0 && $ahead !== null ? round(1 - ($ahead / $total), 2) : ($ticket->status->isOpen() ? 1.0 : null),
            'checked_in_at' => $ticket->checked_in_at->toIso8601String(),
            'called_at' => $ticket->called_at?->toIso8601String(),
        ];
    }
}
