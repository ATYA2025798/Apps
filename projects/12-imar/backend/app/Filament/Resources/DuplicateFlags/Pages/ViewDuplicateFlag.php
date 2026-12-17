<?php

namespace App\Filament\Resources\DuplicateFlags\Pages;

use App\Filament\Resources\DuplicateFlags\DuplicateFlagResource;
use Filament\Resources\Pages\ViewRecord;

class ViewDuplicateFlag extends ViewRecord
{
    protected static string $resource = DuplicateFlagResource::class;

    protected function getHeaderActions(): array
    {
        return [DuplicateFlagResource::mergeAction(), DuplicateFlagResource::dismissAction()];
    }
}
