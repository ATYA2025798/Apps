<?php

namespace App\Filament\Widgets;

use App\Queries\DashboardStats;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

class PeakHoursChart extends ChartWidget
{
    protected static ?int $sort = 4;

    protected ?string $maxHeight = '280px';

    protected int|string|array $columnSpan = ['default' => 1, 'xl' => 5];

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
                'backgroundColor' => '#2B87BC',
                'borderWidth' => 0,
                'borderRadius' => 2,
                'barPercentage' => 0.8,
            ]],
            'labels' => array_map(fn ($h) => sprintf('%02d:00', $h), array_keys($hours)),
        ];
    }

    protected function getOptions(): array|RawJs
    {
        // Single quotes only: Filament prints this inside a double-quoted attribute.
        return RawJs::make(<<<'JS'
        {
            locale: 'en',
            interaction: { mode: 'index', intersect: false },
            plugins: { legend: { display: false } },
            scales: {
                x: { grid: { display: false }, border: { display: false }, ticks: { maxRotation: 0, autoSkipPadding: 16, font: { family: 'IBM Plex Sans Arabic', size: 12 }, color: () => document.documentElement.classList.contains('dark') ? '#8c9da7' : '#5b6a74' } },
                y: { beginAtZero: true, border: { display: false }, grid: { color: () => document.documentElement.classList.contains('dark') ? '#1c272e' : '#eaeef0' }, ticks: { maxTicksLimit: 5, precision: 0, font: { family: 'IBM Plex Sans Arabic', size: 12 }, color: () => document.documentElement.classList.contains('dark') ? '#8c9da7' : '#5b6a74' } },
            },
        }
        JS);
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
