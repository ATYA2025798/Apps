<?php

namespace App\Filament\Widgets;

use App\Queries\DashboardStats;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

class DailyOrdersChart extends ChartWidget
{
    protected static ?int $sort = 4;

    protected ?string $maxHeight = '320px';

    protected int|string|array $columnSpan = ['default' => 1, 'xl' => 8];

    public function getHeading(): string
    {
        return __('admin.widgets.daily_orders');
    }

    protected function getData(): array
    {
        $d = DashboardStats::for(auth()->user())->daily();

        return [
            'datasets' => [
                ['label' => __('admin.widgets.delivered'), 'data' => $d['delivered'], 'stack' => 'o', 'barPercentage' => 0.8],
                ['label' => __('admin.widgets.failed_returned'), 'data' => $d['failed'], 'stack' => 'o', 'barPercentage' => 0.8],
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
            aspectRatio: 2.4,
            interaction: { mode: 'index', intersect: false },
            backgroundColor: (c) => { const d = document.documentElement.classList.contains('dark'); return c.datasetIndex ? (d ? '#e4675d' : '#c8372c') : (d ? '#a9b3b8' : '#4d555b'); },
            borderWidth: 0,
            plugins: { legend: { align: 'end', labels: { boxWidth: 12, boxHeight: 12, font: { family: 'Cairo', size: 13 }, color: () => document.documentElement.classList.contains('dark') ? '#cdd2d4' : '#3b4145' } } },
            scales: {
                x: { stacked: true, grid: { display: false }, border: { display: false }, ticks: { maxRotation: 0, autoSkipPadding: 16, font: { family: 'Cairo', size: 12 }, color: () => document.documentElement.classList.contains('dark') ? '#9aa2a6' : '#61696e' } },
                y: { stacked: true, beginAtZero: true, border: { display: false }, grid: { color: () => document.documentElement.classList.contains('dark') ? '#2a2f33' : '#e5e8e8' }, ticks: { maxTicksLimit: 5, precision: 0, font: { family: 'Cairo', size: 12 }, color: () => document.documentElement.classList.contains('dark') ? '#9aa2a6' : '#61696e' } },
            },
        }
        JS);
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
