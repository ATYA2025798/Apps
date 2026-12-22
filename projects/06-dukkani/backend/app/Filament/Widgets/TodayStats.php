<?php

namespace App\Filament\Widgets;

use App\Queries\SalesReport;
use Filament\Widgets\Widget;

/** Today's money, printed the way the till prints a slip. */
class TodayStats extends Widget
{
    protected static ?int $sort = 2;

    protected string $view = 'filament.widgets.today-stats';

    protected int|string|array $columnSpan = ['default' => 1, 'xl' => 4];

    protected function getViewData(): array
    {
        $shop = auth()->user()->shop_id;
        $today = now('Asia/Gaza')->toDateString();
        $r = app(SalesReport::class);

        return ['s' => $r->summary($shop, $today, $today), 'outstanding' => $r->outstandingDebtMinor($shop)];
    }
}
