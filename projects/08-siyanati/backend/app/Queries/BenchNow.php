<?php

namespace App\Queries;

use App\Enums\CheckResult;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Support\Collection;

/**
 * The repair bench right now: every open ticket as one device in one of six stages. The 3D scene, the numbers under it
 * and the list by status all read this class, so they can never disagree.
 */
final class BenchNow
{
    public const array STAGES = [
        'received' => [TicketStatus::Received],
        'diagnosing' => [TicketStatus::Diagnosing],
        'waiting' => [TicketStatus::WaitingApproval],
        'repair' => [TicketStatus::Approved, TicketStatus::WaitingParts, TicketStatus::Repairing],
        'testing' => [TicketStatus::Testing],
        'done' => [TicketStatus::Ready, TicketStatus::RejectedByCustomer, TicketStatus::CannotRepair],
    ];

    /** The scene draws at most this many devices per stage; the numbers always count all of them. */
    private const int SHOWN = 30;

    /** @var Collection<int, Ticket> */
    private Collection $tickets;

    public function __construct()
    {
        $this->tickets = Ticket::query()->open()->with('device:id,type')->oldest('id')->get(['id', 'device_id', 'status', 'intake_check', 'due_at']);
    }

    /** @return Collection<int, Ticket> */
    public function in(string $stage): Collection
    {
        return $this->tickets->filter(fn (Ticket $t) => in_array($t->status, self::STAGES[$stage], true))->values();
    }

    public function count(TicketStatus ...$statuses): int
    {
        return $this->tickets->filter(fn (Ticket $t) => $statuses === [] || in_array($t->status, $statuses, true))->count();
    }

    /** Same rule as ShopStats::overdueCount(): a device that only waits to be collected is not late. */
    public function late(TicketStatus ...$statuses): int
    {
        $waiting = self::STAGES['done'];

        return $this->tickets->filter(fn (Ticket $t) => ! in_array($t->status, $waiting, true) && $t->due_at?->isPast()
            && ($statuses === [] || in_array($t->status, $statuses, true)))->count();
    }

    public function crackedReceived(): int
    {
        return $this->in('received')->filter(self::cracked(...))->count();
    }

    /** @return array<string, list<array{0: string, 1: string}>> stage => [device type, how it looks] */
    public function scene(): array
    {
        return array_map(fn (string $stage) => $this->in($stage)->take(self::SHOWN)
            ->map(fn (Ticket $t) => [$t->device->type->value, self::look($t)])->all(), array_combine(array_keys(self::STAGES), array_keys(self::STAGES)));
    }

    private static function look(Ticket $t): string
    {
        return match ($t->status) {
            TicketStatus::WaitingApproval => 'tagged',
            TicketStatus::WaitingParts => 'part',
            TicketStatus::Repairing => 'open',
            TicketStatus::Testing => 'bars',
            TicketStatus::Ready => 'lit',
            TicketStatus::RejectedByCustomer, TicketStatus::CannotRepair => 'down',
            default => self::cracked($t) ? 'cracked' : 'dark',
        };
    }

    private static function cracked(Ticket $t): bool
    {
        return ($t->intake_check['screen'] ?? null) === CheckResult::Damaged->value;
    }
}
