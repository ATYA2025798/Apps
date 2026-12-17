<?php

namespace App\Filament\Widgets;

use App\Queries\SalesReport;
use Filament\Widgets\Widget;

/** Top 10 products by revenue over the last 30 days. */
class TopProducts extends Widget
{
    protected static ?int $sort = 3;

    protected string $view = 'filament.widgets.top-products';

    /** @return list<array<string, mixed>> */
    public function getRows(): array
    {
        return app(SalesReport::class)->topProducts(auth()->user()->shop_id,
            now('Asia/Gaza')->subDays(29)->toDateString(), now('Asia/Gaza')->toDateString(), 10);
    }
}
