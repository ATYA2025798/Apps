<?php

namespace App\Filament\Resources\Tickets\Pages;

use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\Tickets\TicketResource;
use App\Models\User;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Exceptions\Halt;

class EditTicket extends EditRecord
{
    protected static string $resource = TicketResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (! empty($data['technician_id']) && ! User::query()->technicians()->whereKey($data['technician_id'])->exists()) {
            Notification::make()->danger()->title(__('siyanati.errors.not_a_technician'))->send();
            throw new Halt;
        }

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return TicketResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
