<?php

namespace App\Filament\Widgets;

use App\Enums\BloodType;
use App\Queries\DashboardStats;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

/** Spec §5: open requests by blood type (with the units still missing). */
class OpenRequestsByTypeChart extends ChartWidget
{
    protected static ?int $sort = 5;

    protected ?string $maxHeight = '240px';

    protected int|string|array $columnSpan = 'full';

    protected ?string $pollingInterval = '30s';

    public function getHeading(): string
    {
        return __('admin.widgets.open_by_type');
    }

    protected function getData(): array
    {
        $s = DashboardStats::for(auth()->user());
        $open = $s->openRequestsByType();
        $missing = $s->missingUnitsByType();

        return [
            'datasets' => [
                ['label' => __('admin.widgets.requests'), 'data' => array_values($open), 'backgroundColor' => '#8793A0', 'borderRadius' => 2, 'maxBarThickness' => 26],
                ['label' => __('admin.widgets.missing_units'), 'data' => array_values($missing), 'backgroundColor' => '#C62828', 'borderRadius' => 2, 'maxBarThickness' => 26],
            ],
            // Chart.js draws on an RTL canvas: isolate each group so the axis reads "O+" and not "+O".
            'labels' => array_map(BloodType::ltr(...), array_keys($open)),
        ];
    }

    protected function getOptions(): array|RawJs
    {
        // Single quotes only: Filament prints this inside a double-quoted attribute.
        return RawJs::make(<<<'JS'
        {
            locale: 'en',
            interaction: { mode: 'index', intersect: false },
            plugins: { legend: { display: true, position: 'top', align: 'end', labels: { boxWidth: 10, boxHeight: 10, padding: 16, font: { family: 'Cairo', size: 12 }, color: () => document.documentElement.classList.contains('dark') ? '#ccd2d8' : '#363d45' } } },
            scales: {
                x: { grid: { display: false }, border: { display: false }, ticks: { font: { family: 'Cairo', size: 13, weight: 600 }, color: () => document.documentElement.classList.contains('dark') ? '#ccd2d8' : '#363d45' } },
                y: { beginAtZero: true, border: { display: false }, grid: { color: () => document.documentElement.classList.contains('dark') ? '#252a2f' : '#e7eaed' }, ticks: { maxTicksLimit: 5, precision: 0, font: { family: 'Cairo', size: 12 }, color: () => document.documentElement.classList.contains('dark') ? '#949da7' : '#626b75' } },
            },
        }
        JS);
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
