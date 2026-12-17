<?php

namespace App\Filament\Widgets;

use App\Queries\DashboardStats;
use Filament\Widgets\ChartWidget;

class PeakHoursChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $maxHeight = '260px';

    public function getHeading(): string
    {
        return __('admin.widgets.peak_hours');
    }

    protected function getData(): array
    {
        $hours = DashboardStats::for(auth()->user())->peakHours();

        return [
            'datasets' => [[
                'label' => __('admin.widgets.arrivals'),
                'data' => array_values($hours),
                'backgroundColor' => '#0369A1',
                'borderRadius' => 3,
            ]],
            'labels' => array_map(fn ($h) => sprintf('%02d:00', $h), array_keys($hours)),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
