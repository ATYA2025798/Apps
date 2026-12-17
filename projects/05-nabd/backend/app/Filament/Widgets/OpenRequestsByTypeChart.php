<?php

namespace App\Filament\Widgets;

use App\Enums\BloodType;
use App\Queries\DashboardStats;
use Filament\Widgets\ChartWidget;

/** Spec §5: open requests by blood type (with the units still missing). */
class OpenRequestsByTypeChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $maxHeight = '260px';

    protected ?string $pollingInterval = '30s';

    public function getHeading(): string
    {
        return __('admin.widgets.open_by_type');
    }

    protected function getData(): array
    {
        $s = DashboardStats::for(auth()->user());
        $open = $s->openRequestsByType();
        $missing = $s->missingUnitsByType();

        return [
            'datasets' => [
                ['label' => __('admin.widgets.requests'), 'data' => array_values($open), 'backgroundColor' => '#B91C1C'],
                ['label' => __('admin.widgets.missing_units'), 'data' => array_values($missing), 'backgroundColor' => '#F43F5E'],
            ],
            // Chart.js draws on an RTL canvas: isolate each group so the axis reads "O+" and not "+O".
            'labels' => array_map(BloodType::ltr(...), array_keys($open)),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
