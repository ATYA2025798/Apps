<?php

namespace App\Filament\Widgets;

use App\Queries\SalesReport;
use Filament\Widgets\ChartWidget;

class Sales30Chart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '260px';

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
                ['label' => __('admin.report.revenue'), 'data' => array_map(fn ($d) => round($d['revenue_minor'] / 100), $days),
                    'borderColor' => '#EA580C', 'backgroundColor' => 'rgba(234,88,12,.15)', 'fill' => true, 'tension' => 0.3],
                ['label' => __('admin.report.profit'), 'data' => array_map(fn ($d) => round($d['profit_minor'] / 100), $days),
                    'borderColor' => '#15803D', 'backgroundColor' => 'transparent', 'tension' => 0.3],
            ],
            'labels' => array_map(fn ($d) => substr($d['date'], 5), $days),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
