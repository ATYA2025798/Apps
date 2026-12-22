<?php

namespace App\Queries;

use App\Domain\Queue\QueueSnapshot;
use App\Enums\TicketStatus;
use App\Models\Doctor;
use App\Models\QueueTicket;
use App\Models\User;
use App\Support\Clock;

/** The waiting hall right now: every door the user may see, who is called or inside, and who waits. Numbers only, no names. */
final class HallState
{
    /** @return list<array{id: int, name: string, room: ?string, number: ?int, status: ?string, waiting: list<int>, eta: ?int}> */
    public static function for(User $user): array
    {
        $today = Clock::today();
        $now = Clock::now();

        return Doctor::query()->visibleTo($user)->active()->with('clinic')->orderBy('room')->orderBy('name')->get()
            ->map(function (Doctor $d) use ($today, $now) {
                $s = QueueSnapshot::build($d, $today, $now);

                return [
                    'id' => $d->id,
                    'name' => $d->displayName(),
                    'room' => $d->room,
                    'number' => $s->current?->number,
                    'status' => $s->current ? ($s->current->status === TicketStatus::Called ? 'called' : 'serving') : null,
                    'waiting' => array_map(fn (QueueTicket $t) => $t->number, $s->waiting),
                    'eta' => $s->waiting === [] ? null : $s->etaMinutes($s->waiting[count($s->waiting) - 1]),
                ];
            })->values()->all();
    }
}
