<?php

namespace App\Filament\Resources\DriverSettlements\Pages;

use App\Filament\Resources\DriverSettlements\DriverSettlementResource;
use Filament\Resources\Pages\ViewRecord;

class ViewDriverSettlement extends ViewRecord
{
    protected static string $resource = DriverSettlementResource::class;

    public function getTitle(): string
    {
        return __('admin.settlement.driver_title', ['name' => $this->getRecord()->driver?->name, 'date' => "\u{2066}{$this->getRecord()->date->format('Y-m-d')}\u{2069}"]);
    }

    protected function getHeaderActions(): array
    {
        return [DriverSettlementResource::closeAction()];
    }
}
