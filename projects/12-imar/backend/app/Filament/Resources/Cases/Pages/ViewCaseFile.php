<?php

namespace App\Filament\Resources\Cases\Pages;

use App\Filament\Resources\Cases\CaseActions;
use App\Filament\Resources\Cases\CaseFileResource;
use Filament\Resources\Pages\ViewRecord;

class ViewCaseFile extends ViewRecord
{
    protected static string $resource = CaseFileResource::class;

    protected function getHeaderActions(): array
    {
        return [CaseActions::advance(), CaseActions::allocate(), CaseActions::assignPartner(), CaseActions::issueCode(), CaseActions::pdf()];
    }
}
