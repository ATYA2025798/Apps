<?php

namespace App\Filament\Resources\Movements\Pages;

use App\Filament\Resources\Movements\InventoryMovementResource;
use Filament\Resources\Pages\ListRecords;

class ListInventoryMovements extends ListRecords
{
    protected static string $resource = InventoryMovementResource::class;
}
