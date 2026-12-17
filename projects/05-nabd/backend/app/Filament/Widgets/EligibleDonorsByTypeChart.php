<?php

namespace App\Filament\Widgets;

use App\Queries\DashboardStats;
use Filament\Widgets\ChartWidget;

/** Spec §5: available donors per blood type (only those past their waiting period). */
class EligibleDonorsByTypeChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $maxHeight = '260px';

    public function getHeading(): string
    {
        return __('admin.widgets.donors_by_type');
    }

    protected function getData(): array
    {
        $d = DashboardStats::for(auth()->user())->eligibleAvailableDonorsByType();

        return [
            'datasets' => [['label' => __('admin.widgets.eligible_donors'), 'data' => array_values($d), 'backgroundColor' => '#15803D']],
            'labels' => array_keys($d),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
