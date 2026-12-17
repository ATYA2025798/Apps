<?php

namespace App\Filament\Resources\MerchantSettlements\Pages;

use App\Filament\Resources\MerchantSettlements\MerchantSettlementResource;
use Filament\Resources\Pages\ListRecords;

class ListMerchantSettlements extends ListRecords
{
    protected static string $resource = MerchantSettlementResource::class;

    protected function getHeaderActions(): array
    {
        return [MerchantSettlementResource::createAction()];
    }
}
