<?php

namespace App\Filament\Resources\BloodRequests\Pages;

use App\Filament\Resources\BloodRequests\BloodRequestResource;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateBloodRequestPage extends CreateRecord
{
    protected static string $resource = BloodRequestResource::class;

    protected static bool $canCreateAnother = false;

    protected function handleRecordCreation(array $data): Model
    {
        return BloodRequestResource::createFromForm($data);
    }

    protected function getCreatedNotification(): ?Notification
    {
        return null; // createFromForm sends its own notice with the number of donors notified
    }

    protected function getRedirectUrl(): string
    {
        return BloodRequestResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
