<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Bills\BillResource;
use App\Filament\Resources\MeterReadings\MeterReadingResource;
use App\Filament\Resources\Payments\PaymentResource;
use App\Filament\Resources\ServiceOrders\ServiceOrderResource;
use App\Filament\Resources\Subscribers\SubscriberResource;
use App\Filament\Support\Fmt;
use App\Models\Setting;
use App\Queries\DashboardKpis;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class KpiStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '120s';

    protected int|array|null $columns = ['md' => 3, 'xl' => 6];

    protected function getStats(): array
    {
        $k = app(DashboardKpis::class);
        $rate = $k->collectionRate();
        $anomalies = $k->anomaliesToReview();
        $suggest = $k->disconnectSuggestions();
        $cvs = $k->costVsSale();
        $cap = Setting::int('official_cap_per_kwh');

        return [
            Stat::make(__('admin.widgets.outstanding'), Fmt::money($k->outstanding()))->icon(Heroicon::OutlinedScale)->color('warning')
                ->url(SubscriberResource::getUrl('index', ['filters' => ['in_debt' => ['isActive' => true]]])),
            Stat::make(__('admin.widgets.collected_week'), Fmt::money($k->collectedThisWeek()))->icon(Heroicon::OutlinedBanknotes)->color('success')
                ->description(__('admin.widgets.since', ['date' => $k->weekStart()->format('Y-m-d')]))
                ->url(PaymentResource::getUrl('index')),
            Stat::make(__('admin.widgets.collection_rate'), $rate ? $rate['rate'].'%' : '-')->icon(Heroicon::OutlinedChartPie)
                ->color($rate && $rate['rate'] < 70 ? 'danger' : 'primary')
                ->description($rate ? $rate['period']->label() : null)->url(BillResource::getUrl('index')),
            Stat::make(__('admin.widgets.anomalies'), $anomalies)->icon(Heroicon::OutlinedExclamationTriangle)->color($anomalies ? 'danger' : 'success')
                ->url(MeterReadingResource::getUrl('index', ['filters' => ['needs_review' => ['isActive' => true]]])),
            Stat::make(__('admin.widgets.disconnect_suggestions'), $suggest)->icon(Heroicon::OutlinedNoSymbol)->color($suggest ? 'warning' : 'success')
                ->url(ServiceOrderResource::getUrl('index')),
            Stat::make(__('admin.widgets.cost_vs_sale'), ($cvs['cost'] === null ? '-' : Fmt::money($cvs['cost'])).' / '.($cvs['sale'] === null ? '-' : Fmt::money($cvs['sale'])))
                ->icon(Heroicon::OutlinedBolt)->color($cvs['cost'] !== null && $cvs['sale'] !== null && $cvs['cost'] >= $cvs['sale'] ? 'danger' : 'primary')
                ->description(__('admin.widgets.cost_vs_sale_desc', ['cap' => Fmt::money($cap)])),
        ];
    }
}
