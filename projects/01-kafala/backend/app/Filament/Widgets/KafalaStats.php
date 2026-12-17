<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Deliveries\DeliveryResource;
use App\Filament\Resources\Orphans\OrphanResource;
use App\Filament\Resources\Sponsorships\SponsorshipResource;
use App\Queries\DashboardStats;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class KafalaStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '60s';

    protected int|array|null $columns = ['md' => 3, 'xl' => 5];

    protected function getStats(): array
    {
        $s = app(DashboardStats::class)->get();
        $total = $s['month_done'] + $s['month_left'];

        return [
            Stat::make(__('admin.widgets.waiting_orphans'), $s['waiting'])->icon(Heroicon::OutlinedUserGroup)
                ->color('warning')->url(OrphanResource::getUrl('index', ['tab' => 'awaiting_sponsor'])),
            Stat::make(__('admin.widgets.active_sponsorships'), $s['active'])->icon(Heroicon::OutlinedHeart)
                ->color('primary')->url(SponsorshipResource::getUrl('index')),
            Stat::make(__('admin.widgets.deliveries_month'), $total ? round($s['month_done'] * 100 / $total).'%' : '—')
                ->description(__('admin.widgets.deliveries_month_desc', ['done' => $s['month_done'], 'left' => $s['month_left']]))
                ->icon(Heroicon::OutlinedTruck)->color('success'),
            Stat::make(__('admin.widgets.videos_pending'), $s['pending_review'])->icon(Heroicon::OutlinedVideoCamera)
                ->color($s['pending_review'] ? 'warning' : 'success')->url(DeliveryResource::getUrl('index')),
            Stat::make(__('admin.widgets.not_viewed'), $s['not_viewed'])->description(__('admin.widgets.not_viewed_desc'))
                ->icon(Heroicon::OutlinedEyeSlash)->color('gray'),
        ];
    }
}
