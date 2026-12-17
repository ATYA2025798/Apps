<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\DispatchBoard;
use App\Filament\Resources\DriverSettlements\DriverSettlementResource;
use App\Queries\DashboardStats;
use App\Support\Money;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Spec §5 dashboard: today's orders by status, success rate, average delivery time, cash with drivers now. */
class TodayStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '30s';

    protected int|array|null $columns = ['md' => 2, 'xl' => 4];

    protected function getStats(): array
    {
        $user = auth()->user();
        $s = DashboardStats::for($user);
        $by = $s->todayByStatus();
        $open = $by['new'] + $by['assigned'] + $by['picked_up'] + $by['on_the_way'];
        $rate = $s->successRate();
        $avg = $s->avgDeliveryMinutes();

        $stats = [
            Stat::make(__('admin.widgets.today_orders'), number_format(array_sum($by)))
                ->description(__('admin.widgets.today_orders_desc', ['new' => $by['new'], 'moving' => $by['assigned'] + $by['picked_up'] + $by['on_the_way'], 'delivered' => $by['delivered'], 'failed' => $by['failed'] + $by['returned']]))
                ->icon(Heroicon::OutlinedArchiveBox)->color($by['new'] > 0 ? 'warning' : 'primary')
                ->url($user->isStaff() ? DispatchBoard::getUrl() : null),
            Stat::make(__('admin.widgets.success_rate'), $rate !== null ? $rate.'%' : '—')
                ->description(__('admin.widgets.success_rate_desc'))
                ->icon(Heroicon::OutlinedCheckCircle)->color($rate === null ? 'gray' : ($rate >= 90 ? 'success' : 'warning')),
            Stat::make(__('admin.widgets.avg_delivery'), $avg !== null ? __('admin.widgets.minutes', ['n' => $avg]) : '—')
                ->description(__('admin.widgets.avg_delivery_desc'))
                ->icon(Heroicon::OutlinedClock)->color('info'),
        ];
        if ($user->isStaff()) {
            $cash = $s->cashWithDrivers();
            $stats[] = Stat::make(__('admin.widgets.cash_with_drivers'), Money::format($cash['amount']))
                ->description(__('admin.widgets.cash_with_drivers_desc', ['n' => $cash['drivers']]))
                ->icon(Heroicon::OutlinedBanknotes)->color('warning')->url(DriverSettlementResource::getUrl('index'));
        } else {
            $stats[] = Stat::make(__('admin.widgets.open_now'), number_format($open))->icon(Heroicon::OutlinedTruck)->color('warning');
        }

        return $stats;
    }
}
