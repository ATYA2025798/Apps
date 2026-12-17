<?php

namespace App\Filament\Resources\MerchantSettlements\Pages;

use App\Filament\Resources\MerchantSettlements\MerchantSettlementResource;
use Filament\Resources\Pages\ViewRecord;

class ViewMerchantSettlement extends ViewRecord
{
    protected static string $resource = MerchantSettlementResource::class;

    protected function getHeaderActions(): array
    {
        return [MerchantSettlementResource::markPaidAction()];
    }
}
