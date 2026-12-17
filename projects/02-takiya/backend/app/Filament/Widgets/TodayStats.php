<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Conflicts\ConflictResource;
use App\Filament\Resources\Inventory\InventoryItemResource;
use App\Filament\Support\Fmt;
use App\Queries\DashboardStats;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TodayStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '30s';

    protected int|array|null $columns = ['md' => 3, 'xl' => 6];

    protected function getStats(): array
    {
        $s = app(DashboardStats::class)->today();

        return [
            Stat::make(__('admin.widgets.cooked_today'), number_format($s['cooked']))->icon(Heroicon::OutlinedFire)->color('primary'),
            Stat::make(__('admin.widgets.distributed_today'), number_format($s['distributed']))->icon(Heroicon::OutlinedHandRaised)->color('success')
                ->description($s['cooked'] ? round($s['distributed'] * 100 / $s['cooked']).'%' : null),
            Stat::make(__('admin.widgets.remaining_today'), number_format($s['remaining']))->icon(Heroicon::OutlinedInboxStack)->color('warning'),
            Stat::make(__('admin.widgets.cost_per_portion'), Fmt::money($s['cost_per_portion'], 'ILS'))->icon(Heroicon::OutlinedBanknotes)->color('gray'),
            Stat::make(__('admin.widgets.pending_conflicts'), $s['conflicts'])->icon(Heroicon::OutlinedExclamationTriangle)
                ->color($s['conflicts'] ? 'danger' : 'success')->url(ConflictResource::getUrl('index')),
            Stat::make(__('admin.widgets.low_stock'), $s['low_stock'])->icon(Heroicon::OutlinedArchiveBox)
                ->color($s['low_stock'] ? 'danger' : 'success')->url(InventoryItemResource::getUrl('index', ['filters' => ['low' => ['isActive' => true]]])),
        ];
    }
}
