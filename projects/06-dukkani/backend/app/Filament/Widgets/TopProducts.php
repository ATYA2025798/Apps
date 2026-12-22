<?php

namespace App\Filament\Widgets;

use App\Queries\SalesReport;
use Filament\Widgets\Widget;

/** Best sellers by revenue over the last 30 days. */
class TopProducts extends Widget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = ['default' => 1, 'xl' => 7];

    protected string $view = 'filament.widgets.top-products';

    /** @return list<array<string, mixed>> */
    public function getRows(): array
    {
        return app(SalesReport::class)->topProducts(auth()->user()->shop_id,
            now('Asia/Gaza')->subDays(29)->toDateString(), now('Asia/Gaza')->toDateString(), 8);
    }
}
