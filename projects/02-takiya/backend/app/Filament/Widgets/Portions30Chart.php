<?php

namespace App\Filament\Widgets;

use App\Queries\DashboardStats;
use Filament\Widgets\ChartWidget;

class Portions30Chart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '260px';

    public function getHeading(): string
    {
        return __('admin.widgets.chart_30');
    }

    protected function getData(): array
    {
        $d = app(DashboardStats::class)->last30Days();

        return [
            'datasets' => [
                ['label' => __('admin.fields.portions_cooked'), 'data' => $d['cooked'], 'borderColor' => '#C2410C', 'backgroundColor' => 'rgba(194,65,12,.15)', 'fill' => true, 'tension' => 0.3],
                ['label' => __('admin.fields.portions_distributed'), 'data' => $d['distributed'], 'borderColor' => '#15803D', 'backgroundColor' => 'transparent', 'tension' => 0.3],
            ],
            'labels' => $d['labels'],
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
