<?php

namespace App\Filament\Widgets;

use App\Enums\GroupStatus;
use App\Filament\Resources\Groups\GroupResource;
use App\Models\Group;
use App\Support\Clock;
use Filament\Widgets\Widget;

/** Groups that open for registration and start next, with the seats that are still free. */
class StartingSoonGroups extends Widget
{
    protected static ?int $sort = 5;

    protected string $view = 'filament.widgets.starting-soon';

    protected int|string|array $columnSpan = ['default' => 1, 'xl' => 4];

    public static function canView(): bool
    {
        return (bool) auth()->user()?->isOffice();
    }

    protected function getViewData(): array
    {
        return [
            'rows' => Group::query()->where('status', GroupStatus::Open->value)->whereDate('start_date', '>=', Clock::today())
                ->with(['course', 'trainer'])->withCount('attendingEnrollments')->orderBy('start_date')->limit(5)->get()
                ->map(fn (Group $g) => [
                    'group' => $g,
                    'taken' => (int) $g->attending_enrollments_count,
                    'days' => (int) Clock::now()->startOfDay()->diffInDays($g->start_date->shiftTimezone(Clock::TZ), true),
                    'url' => GroupResource::getUrl('view', ['record' => $g]),
                ]),
        ];
    }
}
