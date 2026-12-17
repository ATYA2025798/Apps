<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\ExpiryReportPage;
use App\Filament\Resources\Dispenses\DispenseResource;
use App\Filament\Resources\StockConflicts\StockConflictResource;
use App\Filament\Resources\Transfers\TransferRequestResource;
use App\Filament\Support\Fmt;
use App\Models\StockConflict;
use App\Models\TransferRequest;
use App\Queries\ExpiryReport;
use App\Queries\SalesSummary;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class NetworkStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '60s';

    protected int|array|null $columns = ['md' => 3, 'xl' => 5];

    protected function getStats(): array
    {
        $u = auth()->user();
        $s = app(SalesSummary::class);
        $today = $s->today($u);
        $risk = app(ExpiryReport::class)->summary($u, 90);
        $pending = TransferRequest::query()->visibleTo($u)->whereIn('status', ['requested', 'accepted', 'shipped'])->count();
        $conflicts = StockConflict::query()->visibleTo($u)->open()->count();

        return [
            Stat::make(__('admin.widgets.sales_today'), Fmt::money($today['total_minor']))->icon(Heroicon::OutlinedShoppingBag)->color('primary')
                ->description(__('admin.widgets.dispenses_n', ['n' => $today['count']]))->url(DispenseResource::getUrl('index')),
            Stat::make(__('admin.widgets.stock_value'), Fmt::money($s->stockValue($u)))->icon(Heroicon::OutlinedArchiveBox)->color('info')
                ->description(__('admin.widgets.at_cost')),
            Stat::make(__('admin.widgets.at_risk_90'), Fmt::money($risk['at_risk_cost_minor']))->icon(Heroicon::OutlinedClock)->color('warning')
                ->description(__('admin.widgets.at_risk_desc', ['d30' => Fmt::money($risk['d30_cost_minor'])]))->url(ExpiryReportPage::getUrl()),
            Stat::make(__('admin.widgets.pending_transfers'), $pending)->icon(Heroicon::OutlinedArrowsRightLeft)->color($pending ? 'warning' : 'success')
                ->url(TransferRequestResource::getUrl('index')),
            Stat::make(__('admin.widgets.open_conflicts'), $conflicts)->icon(Heroicon::OutlinedExclamationTriangle)->color($conflicts ? 'danger' : 'success')
                ->url(StockConflictResource::getUrl('index')),
        ];
    }
}
