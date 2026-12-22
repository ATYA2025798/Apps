<?php

namespace App\Filament\Widgets;

use App\Enums\BookingStatus;
use App\Filament\Pages\WeeklySchedule;
use App\Models\ClassSession;
use App\Support\Clock;
use Filament\Widgets\Widget;

/** Today's classes with the places that are booked. */
class TodaySessions extends Widget
{
    protected static ?int $sort = 3;

    protected string $view = 'filament.widgets.today-sessions';

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        return [
            'week' => WeeklySchedule::getUrl(),
            'sessions' => ClassSession::query()->with(['gymClass.trainer.user', 'gymClass.section'])
                ->withCount(['bookings as booked_count' => fn ($q) => $q->where('status', '!=', BookingStatus::Cancelled->value)])
                ->whereBetween('starts_at', Clock::dayRange(Clock::today()))->orderBy('starts_at')->get(),
        ];
    }
}
