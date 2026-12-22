<?php

namespace App\Filament\Widgets;

use App\Queries\DashboardStats;
use Filament\Widgets\Widget;

/** Spec §5 dashboard: success rate, average delivery time and today's intake. */
class TodayStats extends Widget
{
    protected static ?int $sort = 5;

    protected string $view = 'filament.widgets.today-stats';

    protected int|string|array $columnSpan = ['default' => 1, 'xl' => 4];

    protected function getViewData(): array
    {
        $s = DashboardStats::for(auth()->user());

        return ['rate' => $s->successRate(), 'minutes' => $s->avgDeliveryMinutes(), 'created' => $s->createdToday(), 'returned' => $s->returnedToday()];
    }
}
