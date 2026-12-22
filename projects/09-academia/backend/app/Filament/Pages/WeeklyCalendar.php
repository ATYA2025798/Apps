<?php

namespace App\Filament\Pages;

use App\Models\GroupSession;
use App\Support\Clock;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;

/** Spec §5 "Groups (weekly calendar)": sessions of the week (Saturday → Friday) by day and room. */
class WeeklyCalendar extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.weekly-calendar';

    protected Width|string|null $maxContentWidth = Width::Full;

    #[Url]
    public int $offset = 0;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.teaching');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.calendar.title');
    }

    public function getTitle(): string
    {
        return __('admin.calendar.title');
    }

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasAnyRole(['admin', 'registrar', 'trainer']);
    }

    public function weekStart(): CarbonImmutable
    {
        $today = Clock::now()->startOfDay();
        // Saturday-based week (Gaza)
        $back = ($today->dayOfWeek + 1) % 7; // Sat=6 → 0

        return $today->subDays($back)->addWeeks($this->offset);
    }

    protected function getViewData(): array
    {
        $start = $this->weekStart();
        $end = $start->addDays(6);
        $u = auth()->user();
        $sessions = GroupSession::query()
            ->whereDate('date', '>=', $start->toDateString())->whereDate('date', '<=', $end->toDateString())
            ->whereHas('group', fn ($query) => $u->isOffice() ? $query : $query->taughtBy($u))
            ->with(['group.course', 'group.room', 'group.trainer'])
            ->orderBy('start_time')->get()
            ->groupBy(fn ($s) => $s->date->toDateString());

        // The day is drawn to scale, so the hours that have sessions decide how much of it is shown.
        $from = min(9, (int) substr((string) ($sessions->flatten()->min('start_time') ?? '09:00'), 0, 2));
        $last = (string) ($sessions->flatten()->max('end_time') ?? '18:00');
        $to = max(18, (int) substr($last, 0, 2) + (substr($last, 3, 2) === '00' ? 0 : 1));
        $at = fn (string $time): float => ((int) substr($time, 0, 2) + (int) substr($time, 3, 2) / 60 - $from) * 100 / ($to - $from);

        return [
            'days' => collect(range(0, 6))->map(function (int $i) use ($start, $sessions, $at) {
                $day = $start->addDays($i);
                $today = $day->toDateString() === Clock::today();
                $now = $today ? $at(Clock::now()->format('H:i')) : null;

                return [
                    'name' => __('admin.weekdays.'.$day->isoWeekday()),
                    'date' => $day->format('j/n'),
                    'today' => $today,
                    'now' => $now !== null && $now >= 0 && $now <= 100 ? $now : null,
                    'slots' => $this->lanes($sessions[$day->toDateString()] ?? collect(), $at),
                ];
            }),
            'from' => $from, 'to' => $to, 'start' => $start, 'end' => $end,
        ];
    }

    /**
     * Puts sessions that overlap (different halls, same hour) next to each other.
     *
     * @param  Collection<int, GroupSession>  $sessions
     * @return list<array{session: GroupSession, top: float, height: float, lane: int, lanes: int}>
     */
    private function lanes(Collection $sessions, \Closure $at): array
    {
        $slots = [];
        $cluster = [];
        $ends = [];
        $close = function () use (&$slots, &$cluster, &$ends) {
            foreach ($cluster as $slot) {
                $slots[] = $slot + ['lanes' => count($ends)];
            }
            $cluster = $ends = [];
        };
        foreach ($sessions as $s) {
            if ($ends !== [] && $s->start_time >= max($ends)) {
                $close();
            }
            $lane = 0;
            while (isset($ends[$lane]) && $ends[$lane] > $s->start_time) {
                $lane++;
            }
            $ends[$lane] = $s->end_time;
            $top = $at((string) $s->start_time);
            $cluster[] = ['session' => $s, 'top' => $top, 'height' => $at((string) $s->end_time) - $top, 'lane' => $lane];
        }
        $close();

        return $slots;
    }
}
