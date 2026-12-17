<?php

namespace App\Filament\Resources\DuplicateFlags\Pages;

use App\Filament\Resources\DuplicateFlags\DuplicateFlagResource;
use Filament\Resources\Pages\ListRecords;

class ListDuplicateFlags extends ListRecords
{
    protected static string $resource = DuplicateFlagResource::class;
}
