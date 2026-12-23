<?php

namespace App\Filament\Pages;

use App\Actions\Classes\GenerateSessions;
use App\Enums\BookingStatus;
use App\Filament\Support\Fmt;
use App\Messaging\MessagingChannel;
use App\Models\ClassSession;
use App\Models\Member;
use App\Models\Section;
use App\Models\Setting;
use App\Notifications\ClassCancelled;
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
        $booked = $session->bookings()->where('status', BookingStatus::Booked->value)->with('member.user')->get()->pluck('member')->filter();
        DB::transaction(function () use ($session) {
            $session->update(['is_cancelled' => ! $session->is_cancelled]);
            if ($session->is_cancelled) {
                $session->bookings()->where('status', BookingStatus::Booked->value)
                    ->update(['status' => BookingStatus::Cancelled->value, 'credit_refunded' => true, 'cancelled_at' => now()]);
            }
        });
        if ($session->is_cancelled) {
            $booked->each(fn (Member $m) => $m->user?->notify(new ClassCancelled($session)));
        }
        // Not everyone has the app or allows notifications: the front desk still tells the booked members, so their names and WhatsApp links stay on screen.
        Notification::make()->title($session->is_cancelled ? __('admin.messages.session_cancelled') : __('admin.messages.session_restored'))->success()
            ->when($session->is_cancelled && $booked->isNotEmpty(), fn (Notification $n) => $n->persistent()->body(__('admin.messages.tell_booked'))
                // Buttons, not links in the body: Filament removes the address of a link whose message has line breaks.
                ->actions($booked->map(fn (Member $m) => Action::make('tell'.$m->id)->link()->label($m->name.' '.$m->phone)->url(app(MessagingChannel::class)->send($m->phone, __('liyaqa.session_cancelled', [
                    'name' => explode(' ', $m->name)[0], 'class' => $session->gymClass?->name, 'time' => Fmt::local($session->starts_at), 'gym' => Setting::get('gym_name'),
                ], 'ar')) ?? 'tel:'.$m->phone, shouldOpenInNewTab: true))->values()->all()))
            ->send();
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
