<?php

namespace App\Filament\Widgets;

use App\Queries\GymStats;
use Filament\Widgets\ChartWidget;

class CheckInsByHourChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $maxHeight = '260px';

    protected int|string|array $columnSpan = 'full';

    protected ?string $pollingInterval = '60s';

    public function getHeading(): string
    {
        return __('admin.widgets.checkins_by_hour');
    }

    protected function getData(): array
    {
        $hours = array_slice(GymStats::checkInsByHour(), 5, 19, true); // 05:00 → 23:00

        return [
            'datasets' => [[
                'label' => __('admin.widgets.visits'),
                'data' => array_values($hours),
                'backgroundColor' => '#15803D',
                'borderRadius' => 3,
            ]],
            'labels' => array_map(fn ($h) => sprintf('%02d', $h), array_keys($hours)),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
