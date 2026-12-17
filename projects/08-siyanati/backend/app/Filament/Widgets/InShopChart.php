<?php

namespace App\Filament\Widgets;

use App\Enums\TicketStatus;
use App\Queries\ShopStats;
use Filament\Widgets\ChartWidget;

/** Spec §5: devices in the shop by status. */
class InShopChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $maxHeight = '260px';

    protected ?string $pollingInterval = '60s';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->isFrontDesk();
    }

    public function getHeading(): string
    {
        return __('admin.widgets.by_status');
    }

    protected function getData(): array
    {
        $d = app(ShopStats::class)->inShopByStatus();
        $statuses = array_map(fn ($v) => TicketStatus::from($v), array_keys($d));

        return [
            'datasets' => [[
                'label' => __('admin.widgets.in_shop'),
                'data' => array_values($d),
                'backgroundColor' => array_map(fn (TicketStatus $s) => $s->hex(), $statuses),
            ]],
            'labels' => array_map(fn (TicketStatus $s) => $s->label(), $statuses),
        ];
    }

    protected function getOptions(): array
    {
        return ['plugins' => ['legend' => ['display' => false]], 'indexAxis' => 'y'];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
