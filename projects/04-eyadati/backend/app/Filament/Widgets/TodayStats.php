<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\QueueBoard;
use App\Filament\Resources\Appointments\AppointmentResource;
use App\Queries\DashboardStats;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TodayStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '30s';

    protected int|array|null $columns = ['md' => 2, 'xl' => 4];

    protected function getStats(): array
    {
        $s = DashboardStats::for(auth()->user());
        $p = $s->patientsToday();
        $wait = $s->avgWaitToday();
        $ns = $s->noShowRate();
        $a = $s->appointmentsToday();

        return [
            Stat::make(__('admin.widgets.patients_today'), number_format($p['total']))
                ->description(__('admin.widgets.patients_today_desc', $p))
                ->icon(Heroicon::OutlinedUsers)->color('primary')->url(QueueBoard::getUrl()),
            Stat::make(__('admin.widgets.avg_wait'), $wait !== null ? __('admin.widgets.minutes', ['n' => $wait]) : '—')
                ->description(__('admin.widgets.avg_wait_desc'))
                ->icon(Heroicon::OutlinedClock)->color($wait === null ? 'gray' : ($wait <= 20 ? 'success' : 'warning')),
            Stat::make(__('admin.widgets.no_show_rate'), $ns['rate'] !== null ? $ns['rate'].'%' : '—')
                ->description(__('admin.widgets.no_show_desc', ['n' => $ns['no_show'], 'total' => $ns['total']]))
                ->icon(Heroicon::OutlinedUserMinus)->color($ns['rate'] !== null && $ns['rate'] > 15 ? 'danger' : 'gray'),
            Stat::make(__('admin.widgets.booked_today'), number_format($a['total']))
                ->description(__('admin.widgets.booked_today_desc', ['n' => $a['pending']]))
                ->icon(Heroicon::OutlinedCalendarDays)->color('info')->url(AppointmentResource::getUrl('index')),
        ];
    }
}
