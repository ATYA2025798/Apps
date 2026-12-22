<?php

namespace App\Filament\Widgets;

use App\Queries\DashboardKpis;
use Filament\Widgets\Widget;

/** The money: what is owed, how each cycle is being collected, and what came in this week. */
class KpiStats extends Widget
{
    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 4];

    protected string $view = 'filament.widgets.kpi-stats';

    protected function getViewData(): array
    {
        $k = app(DashboardKpis::class);

        return [
            'outstanding' => $k->outstanding(),
            'cycles' => $k->recentCycles(),
            'collected' => $k->collectedThisWeek(),
            'since' => $k->weekStart(),
        ];
    }
}
