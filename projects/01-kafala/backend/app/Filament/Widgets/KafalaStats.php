<?php

namespace App\Filament\Widgets;

use App\Models\Payment;
use App\Queries\DashboardStats;
use App\Support\Period;
use Filament\Widgets\Widget;

/** Standing numbers that do not belong to one month: who waits for a sponsor and what is running. */
class KafalaStats extends Widget
{
    protected static ?int $sort = 5;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 4];

    protected string $view = 'filament.widgets.kafala-stats';

    protected function getViewData(): array
    {
        return [
            'stats' => app(DashboardStats::class)->get(),
            'paid' => (int) Payment::query()->where('period_month', Period::currentMonth())->sum('amount_ils_minor'),
        ];
    }
}
