<?php

namespace App\Filament\Resources\Students\Pages;

use App\Actions\Progress\SeedPriorMemorization;
use App\Filament\Resources\Students\StudentResource;
use Filament\Resources\Pages\CreateRecord;

class CreateStudent extends CreateRecord
{
    protected static string $resource = StudentResource::class;

    protected function afterCreate(): void
    {
        app(SeedPriorMemorization::class)->handle($this->record->load('plan'));
    }

    protected function getRedirectUrl(): string
    {
        return StudentResource::getUrl('view', ['record' => $this->record]);
    }
}
