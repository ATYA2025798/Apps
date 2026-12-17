<?php

namespace App\Filament\Widgets;

use App\Queries\SalesSummary;
use Filament\Widgets\ChartWidget;

class Sales30Chart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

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
                'borderColor' => '#0F766E',
                'backgroundColor' => 'rgba(15,118,110,0.12)',
                'fill' => true,
                'tension' => 0.3,
            ]],
            'labels' => array_map(fn ($d) => substr($d, 5), array_keys($daily)),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
