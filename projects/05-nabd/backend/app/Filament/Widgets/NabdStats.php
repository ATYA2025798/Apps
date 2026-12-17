<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\BloodRequests\BloodRequestResource;
use App\Queries\DashboardStats;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class NabdStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '30s';

    protected int|array|null $columns = ['md' => 2, 'xl' => 4];

    protected function getStats(): array
    {
        $s = DashboardStats::for(auth()->user());
        $open = $s->openSummary();
        $avg = $s->averageFulfilmentMinutes();
        $eligible = array_sum($s->eligibleAvailableDonorsByType());

        return [
            Stat::make(__('admin.widgets.open_requests'), number_format($open['open']))
                ->description(__('admin.widgets.open_requests_desc', ['c' => $open['critical'], 'm' => $open['missing']]))
                ->icon(Heroicon::OutlinedBellAlert)->color($open['critical'] > 0 ? 'primary' : 'gray')
                ->url(BloodRequestResource::getUrl('index')),
            Stat::make(__('admin.widgets.avg_fulfilment'), DashboardStats::minutesLabel($avg))
                ->description(__('admin.widgets.avg_fulfilment_desc'))
                ->icon(Heroicon::OutlinedClock)->color('info'),
            Stat::make(__('admin.widgets.eligible_donors'), number_format($eligible))
                ->description(__('admin.widgets.eligible_donors_desc'))
                ->icon(Heroicon::OutlinedHeart)->color('success'),
            Stat::make(__('admin.widgets.donations_30'), number_format($s->donationsLast30Days()))
                ->description(__('admin.widgets.donations_30_desc'))
                ->icon(Heroicon::OutlinedBeaker)->color('warning'),
        ];
    }
}
