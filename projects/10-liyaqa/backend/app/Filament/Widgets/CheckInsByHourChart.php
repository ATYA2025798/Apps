<?php

namespace App\Filament\Widgets;

use App\Queries\DoorDay;
use App\Queries\GymStats;
use Filament\Widgets\Widget;

/** Today at the door as a rack: one peg an hour, one plate for every visit. */
class CheckInsByHourChart extends Widget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected string $view = 'filament.widgets.door-day';

    protected int|string|array $columnSpan = ['default' => 1, 'xl' => 9];

    protected function getViewData(): array
    {
        $hours = DoorDay::hours();
        $now = collect($hours)->firstWhere('now', true);

        return ['hours' => $hours, 'now' => $now, 'usual' => (int) round($now['usual'] ?? 0)] + GymStats::checkInsOn();
    }
}
