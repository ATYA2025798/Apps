<?php

namespace App\Filament\Widgets;

use App\Queries\ShopStats;
use Filament\Widgets\ChartWidget;

class RevenueChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $maxHeight = '260px';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->isOwner();
    }

    public function getHeading(): string
    {
        return __('admin.widgets.revenue_chart');
    }

    protected function getData(): array
    {
        $d = app(ShopStats::class)->revenueByMonth();

        return [
            'datasets' => [
                ['label' => __('admin.widgets.revenue'), 'data' => $d['revenue'], 'backgroundColor' => '#334155'],
                ['label' => __('admin.widgets.parts_profit'), 'data' => $d['parts_profit'], 'backgroundColor' => '#06B6D4'],
            ],
            'labels' => $d['labels'],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
