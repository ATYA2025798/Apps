<?php

namespace App\Filament\Widgets;

use App\Enums\BloodType;
use App\Queries\DashboardStats;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

/** Spec §5: available donors per blood type (only those past their waiting period). */
class EligibleDonorsByTypeChart extends ChartWidget
{
    protected static ?int $sort = 4;

    protected ?string $maxHeight = '370px';

    protected int|string|array $columnSpan = ['default' => 1, 'xl' => 5];

    public function getHeading(): string
    {
        return __('admin.widgets.donors_by_type');
    }

    protected function getData(): array
    {
        $d = DashboardStats::for(auth()->user())->eligibleAvailableDonorsByType();

        return [
            'datasets' => [['label' => __('admin.widgets.eligible_donors'), 'data' => array_values($d), 'backgroundColor' => '#2C8C67', 'borderRadius' => 2, 'maxBarThickness' => 30]],
            // Chart.js draws on an RTL canvas: isolate each group so the axis reads "O+" and not "+O".
            'labels' => array_map(BloodType::ltr(...), array_keys($d)),
        ];
    }

    protected function getOptions(): array|RawJs
    {
        // Single quotes only: Filament prints this inside a double-quoted attribute.
        return RawJs::make(<<<'JS'
        {
            locale: 'en',
            aspectRatio: 1.25,
            interaction: { mode: 'index', intersect: false },
            plugins: { legend: { display: false, position: 'top', align: 'end', labels: { boxWidth: 10, boxHeight: 10, padding: 16, font: { family: 'Cairo', size: 12 }, color: () => document.documentElement.classList.contains('dark') ? '#ccd2d8' : '#363d45' } } },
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
