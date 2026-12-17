<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\AttendanceLive;
use App\Filament\Resources\Installments\InstallmentResource;
use App\Queries\DashboardStats;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AcademyStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '60s';

    protected int|array|null $columns = ['md' => 2, 'xl' => 4];

    public static function canView(): bool
    {
        return (bool) auth()->user()?->isOffice();
    }

    protected function getStats(): array
    {
        $s = new DashboardStats;
        $overdue = $s->overdue();
        $today = $s->todaySessions();

        return [
            Stat::make(__('admin.widgets.active_students'), number_format($s->activeStudents()))
                ->description(__('admin.widgets.active_students_desc', ['groups' => $s->runningGroups()]))
                ->icon(Heroicon::OutlinedUsers)->color('primary'),
            Stat::make(__('admin.widgets.month_revenue'), number_format($s->monthRevenueIls() / 100, 2).' ₪')
                ->description(__('admin.widgets.month_revenue_desc'))
                ->icon(Heroicon::OutlinedBanknotes)->color('success'),
            Stat::make(__('admin.widgets.overdue'), number_format($overdue['count']))
                ->description(__('admin.widgets.overdue_desc', ['amount' => number_format($overdue['amount_ils'] / 100)]))
                ->icon(Heroicon::OutlinedExclamationTriangle)->color($overdue['count'] > 0 ? 'danger' : 'gray')
                ->url(InstallmentResource::getUrl('index')),
            Stat::make(__('admin.widgets.today_sessions'), number_format($today['total']))
                ->description(__('admin.widgets.today_sessions_desc', ['open' => $today['open']]))
                ->icon(Heroicon::OutlinedQrCode)->color('info')->url(AttendanceLive::getUrl()),
        ];
    }
}
