<?php

namespace App\Filament\Widgets;

use App\Queries\DashboardStats;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

class Portions30Chart extends ChartWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '280px';

    public function getHeading(): string
    {
        return __('admin.widgets.chart_30');
    }

    protected function getData(): array
    {
        $d = app(DashboardStats::class)->last30Days();

        return [
            'datasets' => [
                // Bars overlap: what was handed out stands inside what was cooked, so the gap is the leftover.
                ['label' => __('admin.fields.portions_distributed'), 'data' => $d['distributed'], 'backgroundColor' => '#C2410C', 'borderWidth' => 0, 'borderRadius' => 2, 'barPercentage' => 0.55, 'grouped' => false, 'order' => 1],
                ['label' => __('admin.fields.portions_cooked'), 'data' => $d['cooked'], 'backgroundColor' => '#E7C9BA', 'borderWidth' => 0, 'borderRadius' => 2, 'barPercentage' => 0.9, 'grouped' => false, 'order' => 2],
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
            plugins: { legend: { align: 'end', labels: { boxWidth: 12, boxHeight: 12, font: { family: 'Tajawal', size: 13 }, color: () => document.documentElement.classList.contains('dark') ? '#a59791' : '#6b605d' } } },
            scales: {
                x: { grid: { display: false }, border: { display: false }, ticks: { maxRotation: 0, autoSkipPadding: 16, font: { family: 'Tajawal', size: 12 }, color: () => document.documentElement.classList.contains('dark') ? '#a59791' : '#6b605d' } },
                y: { border: { display: false }, grid: { color: () => document.documentElement.classList.contains('dark') ? '#2a2421' : '#ecebec' }, ticks: { maxTicksLimit: 5, callback: (v) => v.toLocaleString('en-US'), font: { family: 'Tajawal', size: 12 }, color: () => document.documentElement.classList.contains('dark') ? '#a59791' : '#6b605d' } },
            },
        }
        JS);
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
