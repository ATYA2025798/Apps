<?php

namespace App\Filament\Resources\Doctors\Pages;

use App\Filament\Resources\Doctors\DoctorResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

/**
 * Read-only doctor page for reception: the weekly schedule is shown read-only, while days off / delays
 * (ExceptionsRelationManager, policy `manageExceptions`) stay editable — reception cannot open EditDoctor.
 */
class ViewDoctor extends ViewRecord
{
    protected static string $resource = DoctorResource::class;

    protected function getHeaderActions(): array
    {
        return [EditAction::make()];
    }
}
