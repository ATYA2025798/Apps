<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderActions;
use App\Filament\Resources\Orders\OrderResource;
use Filament\Resources\Pages\ViewRecord;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    public function getTitle(): string
    {
        return __('admin.resources.order.one').' '.$this->getRecord()->number;
    }

    protected function getHeaderActions(): array
    {
        return [
            OrderActions::assign(),
            OrderActions::unassign(),
            OrderActions::returnToMerchant(),
            OrderActions::shareTracking(),
            OrderActions::openTracking(),
            OrderActions::cancel(),
        ];
    }
}
