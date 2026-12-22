<?php

namespace App\Filament\Widgets;

use App\Queries\DashboardStats;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

class DailyVisitsChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $maxHeight = '280px';

    protected int|string|array $columnSpan = ['default' => 1, 'xl' => 7];

    public function getHeading(): string
    {
        return __('admin.widgets.daily_visits');
    }

    protected function getData(): array
    {
        $d = DashboardStats::for(auth()->user())->dailyVisits();

        return [
            'datasets' => [
                ['label' => __('admin.widgets.appointments'), 'data' => $d['appointments'], 'backgroundColor' => '#2B87BC', 'borderWidth' => 0, 'stack' => 'v'],
                ['label' => __('admin.widgets.walk_ins'), 'data' => $d['walk_ins'], 'backgroundColor' => '#7CCBC2', 'borderWidth' => 0, 'stack' => 'v'],
            ],
            'labels' => $d['labels'],
        ];
    }

    protected function getOptions(): array|RawJs
    {
        // Single quotes only: Filament prints this inside a double-quoted attribute.
        return RawJs::make(<<<'JS'
        {
            locale: 'en',
            interaction: { mode: 'index', intersect: false },
            plugins: { legend: { align: 'start', labels: { boxWidth: 10, boxHeight: 10, font: { family: 'IBM Plex Sans Arabic', size: 12 }, color: () => document.documentElement.classList.contains('dark') ? '#c9d4da' : '#2d3b44' } } },
            scales: {
                x: { stacked: true, grid: { display: false }, border: { display: false }, ticks: { maxRotation: 0, autoSkipPadding: 16, font: { family: 'IBM Plex Sans Arabic', size: 12 }, color: () => document.documentElement.classList.contains('dark') ? '#8c9da7' : '#5b6a74' } },
                y: { stacked: true, beginAtZero: true, border: { display: false }, grid: { color: () => document.documentElement.classList.contains('dark') ? '#1c272e' : '#eaeef0' }, ticks: { maxTicksLimit: 5, precision: 0, font: { family: 'IBM Plex Sans Arabic', size: 12 }, color: () => document.documentElement.classList.contains('dark') ? '#8c9da7' : '#5b6a74' } },
            },
        }
        JS);
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
