<?php

namespace App\Filament\Widgets;

use App\Queries\DashboardStats;
use Filament\Widgets\Widget;

/** Today's portions per distribution point: allocated / distributed / remaining. */
class TodayByPoint extends Widget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.today-by-point';

    protected function getViewData(): array
    {
        return ['rows' => app(DashboardStats::class)->todayByPoint()];
    }
}
