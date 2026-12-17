<?php

namespace App\Filament\Resources\GymClasses\Pages;

use App\Actions\Classes\GenerateSessions;
use App\Filament\Resources\GymClasses\GymClassResource;
use App\Models\GymClass;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageGymClasses extends ManageRecords
{
    protected static string $resource = GymClassResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->after(fn (GymClass $record) => app(GenerateSessions::class)->handle(14, null, $record))];
    }
}
