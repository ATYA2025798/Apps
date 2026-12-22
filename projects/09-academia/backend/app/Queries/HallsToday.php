<?php

namespace App\Queries;

use App\Enums\EnrollmentStatus;
use App\Enums\SessionStatus;
use App\Models\GroupSession;
use App\Models\Room;
use App\Models\User;
use App\Support\Clock;
use Illuminate\Support\Collection;

/**
 * The halls and what happens in them today. The office sees every hall, a trainer only the sessions they teach.
 * The scene on the home page and the numbers under it both come from here.
 */
class HallsToday
{
    private const int SHOWN = 4;

    /** @var Collection<int, GroupSession> */
    public readonly Collection $sessions;

    public function __construct(private readonly User $user)
    {
        $attending = array_map(fn ($s) => $s->value, EnrollmentStatus::attending());
        $this->sessions = GroupSession::query()->whereDate('date', Clock::today())->where('status', '!=', SessionStatus::Cancelled->value)
            ->whereHas('group', fn ($q) => $user->isOffice() ? $q : $q->taughtBy($user))
            ->with(['group' => fn ($q) => $q->with(['course', 'room', 'trainer'])->withCount(['enrollments as attending_count' => fn ($e) => $e->whereIn('status', $attending)])])
            ->withCount(['attendances as present_count' => fn ($q) => $q->whereIn('status', ['present', 'late'])])
            ->orderBy('start_time')->get();
    }

    /**
     * One entry per hall, halls with a session first when there is no room for all of them.
     *
     * @return Collection<int, array{id: int, name: string, capacity: int, session: ?GroupSession, more: int}>
     */
    public function halls(): Collection
    {
        $byRoom = $this->sessions->groupBy(fn (GroupSession $s) => $s->group->room_id ?? 0);
        $halls = Room::query()->when(! $this->user->isOffice(), fn ($q) => $q->whereIn('id', $byRoom->keys()))->orderBy('id')->get()
            ->map(fn (Room $r) => $this->hall($r->id, $r->name, (int) $r->capacity, $byRoom[$r->id] ?? collect()));
        if ($byRoom->has(0)) {
            $halls->push($this->hall(0, __('admin.halls.no_room'), $byRoom[0]->max('group.capacity'), $byRoom[0]));
        }

        return $halls->sortByDesc(fn (array $h) => $h['session'] !== null)->take(self::SHOWN)->sortBy('id')->values();
    }

    public function openCount(): int
    {
        return $this->sessions->filter->isOpen()->count();
    }

    public function presentNow(): int
    {
        return (int) $this->sessions->filter->isOpen()->sum('present_count');
    }

    /** @param Collection<int, GroupSession> $sessions */
    private function hall(int $id, string $name, int $capacity, Collection $sessions): array
    {
        $now = Clock::now();
        // The session that matters now: the open one, then the next one, then the last one that was held.
        $session = $sessions->first(fn (GroupSession $s) => $s->isOpen())
            ?? $sessions->first(fn (GroupSession $s) => $s->status === SessionStatus::Scheduled && $s->endsAt()->gt($now))
            ?? $sessions->last();

        return ['id' => $id, 'name' => $name, 'capacity' => $capacity, 'session' => $session, 'more' => max(0, $sessions->count() - 1)];
    }
}
