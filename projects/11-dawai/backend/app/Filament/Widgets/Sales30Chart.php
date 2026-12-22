<?php

namespace App\Filament\Widgets;

use App\Queries\SalesSummary;
use Filament\Widgets\ChartWidget;

class Sales30Chart extends ChartWidget
{
    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = ['default' => 1, 'xl' => 7];

    protected ?string $maxHeight = '260px';

    public function getHeading(): ?string
    {
        return __('admin.widgets.sales_30');
    }

    protected function getData(): array
    {
        $daily = app(SalesSummary::class)->daily(auth()->user(), 30);

        return [
            'datasets' => [[
                'label' => '₪',
                'data' => array_map(fn ($v) => round($v / 100, 2), array_values($daily)),
                'backgroundColor' => '#0F766E',
                'hoverBackgroundColor' => '#0A5A54',
                'borderRadius' => 4,
                'maxBarThickness' => 14,
            ]],
            'labels' => array_map(fn ($d) => substr($d, 5), array_keys($daily)),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'locale' => 'en-US',
            'plugins' => ['legend' => ['display' => false]],
            'scales' => [
                'x' => ['grid' => ['display' => false], 'ticks' => ['maxRotation' => 0, 'autoSkipPadding' => 16]],
                'y' => ['beginAtZero' => true, 'border' => ['display' => false], 'ticks' => ['maxTicksLimit' => 5]],
            ],
        ];
    }
}
