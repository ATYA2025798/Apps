<?php

namespace App\Filament\Resources\ServiceOrders\Pages;

use App\Filament\Resources\ServiceOrders\ServiceOrderResource;
use App\Filament\Widgets\DisconnectSuggestions;
use App\Filament\Widgets\ReconnectReady;
use Filament\Resources\Pages\ListRecords;

class ListServiceOrders extends ListRecords
{
    protected static string $resource = ServiceOrderResource::class;

    protected function getHeaderWidgets(): array
    {
        return [ReconnectReady::class, DisconnectSuggestions::class];
    }
}
