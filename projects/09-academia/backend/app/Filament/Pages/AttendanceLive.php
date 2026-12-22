<?php

namespace App\Filament\Pages;

use App\Actions\Sessions\CloseSession;
use App\Actions\Sessions\OpenSession;
use App\Exceptions\BusinessRuleException;
use App\Models\GroupSession;
use App\Support\Clock;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

/** Spec §5 "Attendance Live": today's sessions → open → full-screen rotating QR for the hall + live counter. */
class AttendanceLive extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQrCode;

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.attendance-live';

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.teaching');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.live.title');
    }

    public function getTitle(): string
    {
        return __('admin.live.title');
    }

    public static function canAccess(): bool
    {
        $u = auth()->user();

        return (bool) $u && ($u->isAdmin() || ($u->isTrainer() && $u->trainer !== null) || $u->isRegistrar());
    }

    /** @return Collection<int, GroupSession> */
    public function sessions(): Collection
    {
        $u = auth()->user();

        return GroupSession::query()->whereDate('date', Clock::today())
            ->whereHas('group', fn ($query) => $u->isOffice() ? $query : $query->taughtBy($u))
            ->with(['group' => fn ($group) => $group->with(['course', 'room', 'trainer'])->withCount('attendingEnrollments')])
            ->withCount(['attendances as present_count' => fn ($query) => $query->whereIn('status', ['present', 'late'])])
            ->orderBy('start_time')->get();
    }

    public function open(int $id): void
    {
        $session = GroupSession::findOrFail($id);
        abort_unless(auth()->user()->can('run', $session), 403);
        try {
            app(OpenSession::class)->handle($session, auth()->user());
            Notification::make()->success()->title(__('academia.session.opened'))->send();
        } catch (BusinessRuleException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }
    }

    public function close(int $id): void
    {
        $session = GroupSession::findOrFail($id);
        abort_unless(auth()->user()->can('run', $session), 403);
        try {
            $n = app(CloseSession::class)->handle($session, auth()->user());
            Notification::make()->success()->title(__('academia.session.closed', ['count' => $n]))->send();
        } catch (BusinessRuleException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }
    }

    protected function getViewData(): array
    {
        return ['sessions' => $this->sessions()];
    }
}
