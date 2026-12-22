<?php

namespace App\Filament\Resources\HousingUnits\Pages;

use App\Actions\Duplicates\DetectDuplicates;
use App\Filament\Resources\HousingUnits\HousingUnitResource;
use Filament\Resources\Pages\EditRecord;

class EditHousingUnit extends EditRecord
{
    protected static string $resource = HousingUnitResource::class;

    /** A corrected floor or number may now match a neighbour's survey. */
    protected function afterSave(): void
    {
        app(DetectDuplicates::class)->handle($this->getRecord()->refresh());
    }
}
