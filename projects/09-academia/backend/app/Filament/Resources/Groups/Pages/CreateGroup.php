<?php

namespace App\Filament\Resources\Groups\Pages;

use App\Actions\Groups\GenerateSessions;
use App\Filament\Resources\Groups\GroupResource;
use Filament\Resources\Pages\CreateRecord;

class CreateGroup extends CreateRecord
{
    protected static string $resource = GroupResource::class;

    /** Sessions are generated automatically from the schedule (spec §2). */
    protected function afterCreate(): void
    {
        app(GenerateSessions::class)->handle($this->record);
        GroupResource::warnClashes($this->record);
    }

    protected function getRedirectUrl(): string
    {
        return GroupResource::getUrl('edit', ['record' => $this->record]);
    }
}
