<?php

namespace App\Filament\Resources\Doctors\Pages;

use App\Filament\Resources\Doctors\DoctorResource;
use Filament\Resources\Pages\CreateRecord;

class CreateDoctor extends CreateRecord
{
    protected static string $resource = DoctorResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $data + ['clinic_id' => auth()->user()->clinic_id];
    }

    protected function getRedirectUrl(): string
    {
        return DoctorResource::getUrl('edit', ['record' => $this->record]);
    }
}
