<?php

namespace App\Filament\Widgets;

use App\Enums\DriverSettlementStatus;
use App\Filament\Resources\DriverSettlements\DriverSettlementResource;
use App\Models\DriverSettlement;
use App\Queries\DashboardStats;
use Filament\Widgets\Widget;

/** The company's cash that is still in the drivers' pockets, largest first. */
class DriverCash extends Widget
{
    protected static ?int $sort = 3;

    protected string $view = 'filament.widgets.driver-cash';

    protected int|string|array $columnSpan = ['default' => 1, 'xl' => 4];

    public static function canView(): bool
    {
        return auth()->user()?->isStaff() ?? false;
    }

    protected function getViewData(): array
    {
        $rows = DriverSettlement::query()->with('driver')->where('status', DriverSettlementStatus::Open)
            ->where('expected_handover', '>', 0)->orderByDesc('expected_handover')->limit(6)->get();

        return [
            'total' => DashboardStats::for(auth()->user())->cashWithDrivers()['amount'],
            'rows' => $rows,
            'most' => max(1, (int) $rows->max('expected_handover')),
            'all' => DriverSettlementResource::getUrl('index', ['filters' => ['status' => ['value' => 'open']]]),
        ];
    }
}
