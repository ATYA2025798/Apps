<?php

namespace App\Filament\Widgets;

use App\Enums\Currency;
use App\Filament\Resources\CheckIns\CheckInResource;
use App\Filament\Resources\Members\MemberResource;
use App\Filament\Resources\Payments\PaymentResource;
use App\Filament\Support\Fmt;
use App\Queries\GymStats;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Spec §5 Dashboard: active members, check-ins today, month revenue, bookings today. */
class GymOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '60s';

    protected int|array|null $columns = ['md' => 2, 'xl' => 4];

    protected function getStats(): array
    {
        $m = GymStats::members();
        $c = GymStats::checkInsOn();
        $r = GymStats::revenueThisMonth();
        $b = GymStats::bookingsToday();

        return [
            Stat::make(__('admin.widgets.active_members'), number_format($m['active']))
                ->description(__('admin.widgets.active_members_desc', ['frozen' => $m['frozen'], 'expiring' => $m['expiring']]))
                ->icon(Heroicon::OutlinedUserGroup)->color('primary')->url(MemberResource::getUrl('index')),
            Stat::make(__('admin.widgets.checkins_today'), number_format($c['visits']))
                ->description(__('admin.widgets.checkins_today_desc', ['denied' => $c['denied']]))
                ->icon(Heroicon::OutlinedQrCode)->color($c['denied'] > 0 ? 'warning' : 'success')->url(CheckInResource::getUrl('index')),
            Stat::make(__('admin.widgets.revenue_month'), Fmt::money($r['ils_minor'], Currency::ILS))
                ->description(__('admin.widgets.revenue_month_desc', ['count' => $r['count']]))
                ->icon(Heroicon::OutlinedBanknotes)->color('success')->url(PaymentResource::getUrl('index')),
            Stat::make(__('admin.widgets.bookings_today'), number_format($b['bookings']))
                ->description(__('admin.widgets.bookings_today_desc', ['sessions' => $b['sessions']]))
                ->icon(Heroicon::OutlinedCalendarDays)->color('info'),
        ];
    }
}
