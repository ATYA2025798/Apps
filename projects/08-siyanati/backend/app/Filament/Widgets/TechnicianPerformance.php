<?php

namespace App\Filament\Widgets;

use App\Queries\ShopStats;
use Filament\Widgets\Widget;

/** Spec §5: technician performance this month. */
class TechnicianPerformance extends Widget
{
    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = ['default' => 1, 'xl' => 5];

    protected string $view = 'filament.widgets.technician-performance';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->isFrontDesk();
    }

    protected function getViewData(): array
    {
        return ['rows' => app(ShopStats::class)->technicians()];
    }
}
