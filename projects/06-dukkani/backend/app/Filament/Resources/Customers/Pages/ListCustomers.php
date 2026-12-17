<?php

namespace App\Filament\Resources\Customers\Pages;

use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Support\Fmt;
use App\Queries\SalesReport;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCustomers extends ListRecords
{
    protected static string $resource = CustomerResource::class;

    public function getSubheading(): ?string
    {
        return __('admin.messages.outstanding_total', ['amount' => Fmt::money(app(SalesReport::class)->outstandingDebtMinor(auth()->user()->shop_id))]);
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
