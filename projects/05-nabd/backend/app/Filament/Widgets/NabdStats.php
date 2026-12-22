<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\BloodRequests\BloodRequestResource;
use App\Queries\DashboardStats;
use Filament\Widgets\Widget;

/** The four figures of spec §5, as one ruled strip under the rail. */
class NabdStats extends Widget
{
    protected static ?int $sort = 2;

    protected string $view = 'filament.widgets.nabd-stats';

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $s = DashboardStats::for(auth()->user());

        return [
            'open' => $s->openSummary(),
            'average' => DashboardStats::minutesLabel($s->averageFulfilmentMinutes()),
            'eligible' => array_sum($s->eligibleAvailableDonorsByType()),
            'donations' => $s->donationsLast30Days(),
            'url' => BloodRequestResource::getUrl('index'),
        ];
    }
}
