<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Sales\SaleResource;
use App\Filament\Support\Fmt;
use App\Models\Product;
use App\Models\Sale;
use App\Queries\SalesReport;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TodayStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '60s';

    protected int|array|null $columns = ['md' => 3, 'xl' => 5];

    protected function getStats(): array
    {
        $shop = auth()->user()->shop_id;
        $today = now('Asia/Gaza')->toDateString();
        $r = app(SalesReport::class);
        $s = $r->summary($shop, $today, $today);
        $low = Product::query()->forShop($shop)->lowStock()->count();
        $review = Sale::query()->forShop($shop)->needsReview()->count();

        return [
            Stat::make(__('admin.widgets.sales_today'), Fmt::money($s['revenue_minor']))->icon(Heroicon::OutlinedShoppingCart)->color('primary')
                ->description(__('admin.widgets.receipts', ['n' => $s['sales_count']])),
            Stat::make(__('admin.widgets.profit_today'), Fmt::money($s['profit_minor']))->icon(Heroicon::OutlinedArrowTrendingUp)->color('success')
                ->description($s['revenue_minor'] ? round($s['profit_minor'] * 100 / $s['revenue_minor']).'%' : null),
            Stat::make(__('admin.widgets.outstanding'), Fmt::money($r->outstandingDebtMinor($shop)))->icon(Heroicon::OutlinedBookOpen)->color('warning')
                ->description(__('admin.widgets.debt_today', ['amount' => Fmt::money($s['debt_minor'])]))
                ->url(CustomerResource::getUrl('index')),
            Stat::make(__('admin.widgets.low_stock'), $low)->icon(Heroicon::OutlinedArchiveBox)->color($low ? 'danger' : 'success')
                ->url(ProductResource::getUrl('index', ['filters' => ['low' => ['isActive' => true]]])),
            Stat::make(__('admin.widgets.needs_review'), $review)->icon(Heroicon::OutlinedShieldExclamation)->color($review ? 'danger' : 'success')
                ->url(SaleResource::getUrl('index', ['filters' => ['needs_review' => ['isActive' => true]]])),
        ];
    }
}
