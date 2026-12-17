<?php

namespace App\Filament\Resources\PowerSources\Pages;

use App\Filament\Resources\PowerSources\PowerSourceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePowerSources extends ManageRecords
{
    protected static string $resource = PowerSourceResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
