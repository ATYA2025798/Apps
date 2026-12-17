<?php

namespace App\Filament\Pages;

use App\Actions\Classes\GenerateSessions;
use App\Enums\BookingStatus;
use App\Models\ClassSession;
use App\Models\Section;
use App\Support\Clock;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;

/** Spec §5 "Classes & Sessions (تقويم أسبوعي)": Saturday-first week grid with seats, cancel/restore per session. */
class WeeklySchedule extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.weekly-schedule';

    protected Width|string|null $maxContentWidth = Width::Full;

    public int $weekOffset = 0;

    public ?int $sectionId = null;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isStaff();
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.classes');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.schedule_page');
    }

    public function getTitle(): string
    {
        return __('admin.schedule_page');
    }

    public function weekStart(): CarbonImmutable
    {
        $today = Clock::now()->startOfDay();
        $back = ($today->dayOfWeek + 1) % 7; // days since Saturday

        return $today->subDays($back)->addWeeks($this->weekOffset);
    }

    protected function getViewData(): array
    {
        $start = $this->weekStart();
        $sessions = ClassSession::query()
            ->with(['gymClass.trainer.user', 'gymClass.section'])
            ->withCount(['bookings as booked_count' => fn ($q) => $q->where('status', '!=', BookingStatus::Cancelled->value)])
            ->whereBetween('starts_at', [$start->utc(), $start->addDays(7)->utc()])
            ->when($this->sectionId, fn ($q) => $q->whereHas('gymClass', fn ($c) => $c->where('section_id', $this->sectionId)))
            ->orderBy('starts_at')->get()
            ->groupBy(fn (ClassSession $s) => Clock::today($s->starts_at));

        return [
            'days' => collect(range(0, 6))->map(fn ($i) => $start->addDays($i)),
            'sessions' => $sessions,
            'sections' => Section::query()->orderBy('id')->get(),
            'today' => Clock::today(),
        ];
    }

    public function shiftWeek(int $by): void
    {
        $this->weekOffset = $by === 0 ? 0 : $this->weekOffset + $by;
    }

    public function toggleCancelled(int $sessionId): void
    {
        abort_unless(auth()->user()->can('update', ClassSession::find($sessionId) ?? new ClassSession), 403);
        $session = ClassSession::query()->findOrFail($sessionId);
        DB::transaction(function () use ($session) {
            $session->update(['is_cancelled' => ! $session->is_cancelled]);
            if ($session->is_cancelled) {
                $session->bookings()->where('status', BookingStatus::Booked->value)
                    ->update(['status' => BookingStatus::Cancelled->value, 'credit_refunded' => true, 'cancelled_at' => now()]);
            }
        });
        Notification::make()->title($session->is_cancelled ? __('admin.messages.session_cancelled') : __('admin.messages.saved'))->success()->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generate')->label(__('admin.actions.generate_sessions'))->icon(Heroicon::OutlinedArrowPath)->color('gray')
                ->visible(fn () => auth()->user()->isAdmin())
                ->action(fn () => Notification::make()->title(__('admin.messages.sessions_generated', ['n' => app(GenerateSessions::class)->handle(14)]))->success()->send()),
        ];
    }
}
