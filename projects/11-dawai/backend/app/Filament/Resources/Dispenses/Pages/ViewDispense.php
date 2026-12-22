<?php

namespace App\Filament\Resources\Dispenses\Pages;

use App\Filament\Resources\Dispenses\DispenseResource;
use Filament\Resources\Pages\ViewRecord;

class ViewDispense extends ViewRecord
{
    protected static string $resource = DispenseResource::class;

    protected function getHeaderActions(): array
    {
        return [DispenseResource::invoiceAction()];
    }
}
