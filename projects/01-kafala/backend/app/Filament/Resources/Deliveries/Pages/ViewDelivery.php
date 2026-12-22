<?php

namespace App\Filament\Resources\Deliveries\Pages;

use App\Filament\Resources\Deliveries\DeliveryResource;
use Filament\Resources\Pages\ViewRecord;

class ViewDelivery extends ViewRecord
{
    protected static string $resource = DeliveryResource::class;

    public function getTitle(): string
    {
        return $this->getRecord()->payment->sponsorship->orphan->full_name;
    }

    protected function getHeaderActions(): array
    {
        return [
            DeliveryResource::approveAction(),
            DeliveryResource::rejectAction(),
            DeliveryResource::whatsappAction(),
        ];
    }
}
