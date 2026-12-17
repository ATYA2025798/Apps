<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\TicketsBoard;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\Parts\PartResource;
use App\Queries\ShopStats;
use App\Support\Money;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ShopOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '60s';

    protected int|array|null $columns = ['md' => 2, 'xl' => 4];

    public static function canView(): bool
    {
        return (bool) auth()->user()?->isFrontDesk();
    }

    protected function getStats(): array
    {
        $s = app(ShopStats::class);
        $days = (int) config('siyanati.ready_uncollected_days');
        $inShop = array_sum($s->inShopByStatus());
        $ready = $s->readyUncollectedQuery()->count();
        $month = $s->month();
        $stats = [
            Stat::make(__('admin.widgets.in_shop'), number_format($inShop))
                ->description(__('admin.widgets.in_shop_desc', ['overdue' => $s->overdueCount()]))
                ->icon(Heroicon::OutlinedWrenchScrewdriver)->color('primary')->url(TicketsBoard::getUrl()),
            Stat::make(__('admin.widgets.ready_uncollected', ['days' => $days]), number_format($ready))
                ->description(__('admin.widgets.ready_uncollected_desc'))
                ->icon(Heroicon::OutlinedClock)->color($ready > 0 ? 'warning' : 'success'),
            Stat::make(__('admin.widgets.waiting_approval'), number_format($s->waitingApprovalCount()))
                ->description(__('admin.widgets.waiting_approval_desc'))->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)->color('info'),
        ];
        if (auth()->user()->isOwner()) {
            $stats[] = Stat::make(__('admin.widgets.month_revenue'), Money::format($month['revenue']))
                ->description(__('admin.widgets.month_revenue_desc', ['count' => $month['delivered']]))
                ->icon(Heroicon::OutlinedBanknotes)->color('success')->url(InvoiceResource::getUrl('index'));
        } else {
            $low = $s->lowStockCount();
            $stats[] = Stat::make(__('admin.widgets.low_stock'), number_format($low))->icon(Heroicon::OutlinedCpuChip)
                ->color($low ? 'danger' : 'gray')->url(PartResource::getUrl('index'));
        }

        return $stats;
    }
}
