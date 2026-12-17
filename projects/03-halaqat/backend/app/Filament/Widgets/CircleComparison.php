<?php

namespace App\Filament\Widgets;

use App\Queries\DashboardStats;
use Filament\Widgets\Widget;

/** Circles side by side over the last 30 days: students, new pages, average grade, attendance. */
class CircleComparison extends Widget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.circle-comparison';

    protected function getViewData(): array
    {
        return ['rows' => DashboardStats::for(auth()->user())->circleComparison()];
    }
}
