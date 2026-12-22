<?php

namespace App\Filament\Widgets;

use App\Enums\TicketStatus;
use App\Filament\Resources\Parts\PartResource;
use App\Filament\Resources\Tickets\TicketResource;
use App\Queries\BenchNow;
use App\Queries\ShopStats;
use Filament\Widgets\Widget;

/** Spec §5: devices in the shop by status, and how many of each are past the promised date. */
class InShopChart extends Widget
{
    protected static ?int $sort = 3;

    protected static bool $isLazy = false;

    protected string $view = 'filament.widgets.by-status';

    protected int|string|array $columnSpan = ['default' => 1, 'xl' => 5];

    public static function canView(): bool
    {
        return (bool) auth()->user()?->isFrontDesk();
    }

    protected function getViewData(): array
    {
        $bench = new BenchNow;

        return [
            'rows' => array_map(fn (TicketStatus $s) => [
                'label' => $s->forStaff(),
                'count' => $bench->count($s),
                'late' => $bench->late($s),
                'url' => TicketResource::getUrl('index', ['filters' => ['status' => ['values' => [$s->value]]]]),
            ], TicketStatus::open()),
            'low' => app(ShopStats::class)->lowStockCount(),
            'parts' => PartResource::getUrl('index'),
        ];
    }
}
