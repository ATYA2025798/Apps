<?php

namespace App\Filament\Resources\DriverSettlements\Pages;

use App\Filament\Resources\DriverSettlements\DriverSettlementResource;
use Filament\Resources\Pages\ViewRecord;

class ViewDriverSettlement extends ViewRecord
{
    protected static string $resource = DriverSettlementResource::class;

    protected function getHeaderActions(): array
    {
        return [DriverSettlementResource::closeAction()];
    }
}
