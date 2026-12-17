<?php

namespace App\Filament\Resources\Trainers\Pages;

use App\Enums\Role;
use App\Filament\Resources\Trainers\TrainerResource;
use App\Models\Trainer;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageTrainers extends ManageRecords
{
    protected static string $resource = TrainerResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->after(fn (Trainer $record) => $record->user?->assignRole(Role::Trainer->value))];
    }
}
