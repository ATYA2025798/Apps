<?php

namespace App\Filament\Resources\Cases\Pages;

use App\Filament\Resources\Cases\CaseFileResource;
use Filament\Resources\Pages\ListRecords;

class ListCaseFiles extends ListRecords
{
    protected static string $resource = CaseFileResource::class;
}
