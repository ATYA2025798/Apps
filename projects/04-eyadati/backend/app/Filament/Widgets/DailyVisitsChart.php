<?php

namespace App\Filament\Widgets;

use App\Queries\DashboardStats;
use Filament\Widgets\ChartWidget;

class DailyVisitsChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $maxHeight = '260px';

    public function getHeading(): string
    {
        return __('admin.widgets.daily_visits');
    }

    protected function getData(): array
    {
        $d = DashboardStats::for(auth()->user())->dailyVisits();

        return [
            'datasets' => [
                ['label' => __('admin.widgets.appointments'), 'data' => $d['appointments'], 'backgroundColor' => '#0369A1', 'stack' => 'v'],
                ['label' => __('admin.widgets.walk_ins'), 'data' => $d['walk_ins'], 'backgroundColor' => '#14B8A6', 'stack' => 'v'],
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
