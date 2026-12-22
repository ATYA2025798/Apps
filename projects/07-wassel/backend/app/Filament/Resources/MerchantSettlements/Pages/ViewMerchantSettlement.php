<?php

namespace App\Filament\Resources\MerchantSettlements\Pages;

use App\Filament\Resources\MerchantSettlements\MerchantSettlementResource;
use Filament\Resources\Pages\ViewRecord;

class ViewMerchantSettlement extends ViewRecord
{
    protected static string $resource = MerchantSettlementResource::class;

    public function getTitle(): string
    {
        return __('admin.settlement.merchant_title', ['name' => $this->getRecord()->merchant?->name]);
    }

    protected function getHeaderActions(): array
    {
        return [MerchantSettlementResource::markPaidAction()];
    }
}
