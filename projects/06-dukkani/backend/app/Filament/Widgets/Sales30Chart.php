<?php

namespace App\Filament\Widgets;

use App\Queries\SalesReport;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

class Sales30Chart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = ['default' => 1, 'xl' => 8];

    protected ?string $maxHeight = '400px';

    public function getHeading(): string
    {
        return __('admin.widgets.chart_30');
    }

    protected function getData(): array
    {
        $to = now('Asia/Gaza')->toDateString();
        $from = now('Asia/Gaza')->subDays(29)->toDateString();
        $days = app(SalesReport::class)->byDay(auth()->user()->shop_id, $from, $to);

        return [
            'datasets' => [
                // Bars overlap: profit stands inside sales, so what is left of the bar is the cost of the goods.
                ['label' => __('admin.report.profit'), 'data' => array_map(fn ($d) => round($d['profit_minor'] / 100), $days),
                    'backgroundColor' => '#C9480C', 'borderRadius' => 2, 'barPercentage' => 0.8, 'grouped' => false, 'order' => 1],
                ['label' => __('admin.report.revenue'), 'data' => array_map(fn ($d) => round($d['revenue_minor'] / 100), $days),
                    'backgroundColor' => '#8595AC', 'borderRadius' => 2, 'barPercentage' => 0.8, 'grouped' => false, 'order' => 2],
            ],
            'labels' => array_map(fn ($d) => substr($d['date'], 5), $days),
        ];
    }

    protected function getOptions(): array|RawJs
    {
        // Single quotes only: Filament prints this inside a double-quoted attribute.
        return RawJs::make(<<<'JS'
        {
            locale: 'en',
            aspectRatio: 1.9,
            interaction: { mode: 'index', intersect: false },
            plugins: { legend: { align: 'end', labels: { boxWidth: 12, boxHeight: 12, font: { family: 'Tajawal', size: 13 }, color: () => document.documentElement.classList.contains('dark') ? '#c9d1dc' : '#364255' } } },
            scales: {
                x: { grid: { display: false }, border: { display: false }, ticks: { maxRotation: 0, autoSkipPadding: 16, font: { family: 'Tajawal', size: 12 }, color: () => document.documentElement.classList.contains('dark') ? '#93a0b0' : '#5f6b7c' } },
                y: { beginAtZero: true, border: { display: false }, grid: { color: () => document.documentElement.classList.contains('dark') ? '#232d3b' : '#e6eaef' }, ticks: { maxTicksLimit: 5, callback: (v) => v.toLocaleString('en-US'), font: { family: 'Tajawal', size: 12 }, color: () => document.documentElement.classList.contains('dark') ? '#93a0b0' : '#5f6b7c' } },
            },
        }
        JS);
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
