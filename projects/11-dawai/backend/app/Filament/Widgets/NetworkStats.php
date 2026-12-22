<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\ExpiryReportPage;
use App\Filament\Resources\Batches\BatchResource;
use App\Filament\Resources\Dispenses\DispenseResource;
use App\Filament\Resources\StockConflicts\StockConflictResource;
use App\Filament\Resources\Transfers\TransferRequestResource;
use App\Models\StockConflict;
use App\Models\TransferRequest;
use App\Queries\ExpiryReport;
use App\Queries\SalesSummary;
use Filament\Widgets\Widget;

/** The network (or one pharmacy) in five figures on one sheet. */
class NetworkStats extends Widget
{
    protected static ?int $sort = 2;

    protected string $view = 'filament.widgets.network-stats';

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $u = auth()->user();
        $sales = app(SalesSummary::class);

        return [
            'today' => $sales->today($u),
            'stock' => $sales->stockValue($u),
            'risk' => app(ExpiryReport::class)->summary($u, 90)['at_risk_cost_minor'],
            'transfers' => TransferRequest::query()->visibleTo($u)->whereIn('status', ['requested', 'accepted', 'shipped'])->count(),
            'conflicts' => StockConflict::query()->visibleTo($u)->open()->count(),
            'urls' => [
                'sales' => DispenseResource::getUrl('index'),
                'stock' => BatchResource::getUrl('index'),
                'risk' => ExpiryReportPage::getUrl(),
                'transfers' => TransferRequestResource::getUrl('index'),
                'conflicts' => StockConflictResource::getUrl('index'),
            ],
        ];
    }
}
