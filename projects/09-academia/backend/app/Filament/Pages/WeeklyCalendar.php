<?php

namespace App\Filament\Pages;

use App\Models\GroupSession;
use App\Support\Clock;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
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

        $days = collect(range(0, 6))->map(fn ($i) => $start->addDays($i));

        return ['days' => $days, 'sessions' => $sessions, 'today' => Clock::today(), 'start' => $start, 'end' => $end];
    }
}
