<?php

namespace App\Filament\Resources\Subscribers\Pages;

use App\Enums\BillingType;
use App\Filament\Resources\Subscribers\SubscriberResource;
use App\Models\Meter;
use Filament\Resources\Pages\CreateRecord;

class CreateSubscriber extends CreateRecord
{
    protected static string $resource = SubscriberResource::class;

    /** Metered subscribers get their meter in the same step. */
    protected function afterCreate(): void
    {
        $state = $this->form->getRawState();
        if ($this->record->billing_type === BillingType::Metered && filled($state['meter_serial'] ?? null)) {
            Meter::query()->create([
                'subscriber_id' => $this->record->id,
                'serial' => $state['meter_serial'],
                'start_reading' => (int) ($state['meter_start'] ?? 0),
                'installed_at' => now()->toDateString(),
            ]);
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
