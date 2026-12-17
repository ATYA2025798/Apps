<?php

namespace App\Filament\Widgets;

use App\Queries\DashboardStats;
use Filament\Widgets\ChartWidget;

class DailyOrdersChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $maxHeight = '260px';

    protected int|string|array $columnSpan = 'full';

    public function getHeading(): string
    {
        return __('admin.widgets.daily_orders');
    }

    protected function getData(): array
    {
        $d = DashboardStats::for(auth()->user())->daily();

        return [
            'datasets' => [
                ['label' => __('admin.widgets.delivered'), 'data' => $d['delivered'], 'backgroundColor' => '#0A0A0A', 'stack' => 'o'],
                ['label' => __('admin.widgets.failed_returned'), 'data' => $d['failed'], 'backgroundColor' => '#B91C1C', 'stack' => 'o'],
            ],
            'labels' => $d['labels'],
        ];
    }

    protected function getOptions(): array
    {
        return ['scales' => ['x' => ['stacked' => true], 'y' => ['stacked' => true]]];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
