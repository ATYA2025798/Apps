<?php

namespace App\Filament\Widgets;

use App\Queries\ShopStats;
use App\Support\Money;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

class RevenueChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $maxHeight = '340px';

    protected int|string|array $columnSpan = ['default' => 1, 'xl' => 7];

    public static function canView(): bool
    {
        return (bool) auth()->user()?->isOwner();
    }

    public function getHeading(): string
    {
        return __('admin.widgets.revenue_chart');
    }

    public function getDescription(): string
    {
        $month = app(ShopStats::class)->month();

        return __('admin.widgets.month_revenue').' '.Money::format($month['revenue']).__('admin.widgets.join')
            .trans_choice('admin.widgets.month_delivered', $month['delivered']);
    }

    protected function getData(): array
    {
        $d = app(ShopStats::class)->revenueByMonth();

        return [
            'datasets' => [
                ['label' => __('admin.widgets.revenue'), 'data' => $d['revenue']],
                ['label' => __('admin.widgets.parts_profit'), 'data' => $d['parts_profit']],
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
            aspectRatio: 1.9,
            interaction: { mode: 'index', intersect: false },
            backgroundColor: (c) => { const d = document.documentElement.classList.contains('dark'); return c.datasetIndex ? (d ? '#c79a62' : '#b87f3f') : (d ? '#8aa2ba' : '#4c6178'); },
            borderWidth: 0,
            borderRadius: 2,
            categoryPercentage: 0.66,
            plugins: { legend: { align: 'end', labels: { boxWidth: 12, boxHeight: 12, font: { family: 'IBM Plex Sans Arabic', size: 13 }, color: () => document.documentElement.classList.contains('dark') ? '#c8d1da' : '#38444f' } } },
            scales: {
                x: { grid: { display: false }, border: { display: false }, ticks: { font: { family: 'IBM Plex Sans Arabic', size: 12 }, color: () => document.documentElement.classList.contains('dark') ? '#93a1ae' : '#5d6b78' } },
                y: { beginAtZero: true, border: { display: false }, grid: { color: () => document.documentElement.classList.contains('dark') ? '#262f38' : '#e6ebef' }, ticks: { maxTicksLimit: 5, precision: 0, font: { family: 'IBM Plex Sans Arabic', size: 12 }, color: () => document.documentElement.classList.contains('dark') ? '#93a1ae' : '#5d6b78' } },
            },
        }
        JS);
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
