<?php

namespace App\Filament\Resources\Customers\Pages;

use App\Filament\Resources\Customers\CustomerResource;
use App\Models\Customer;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewCustomer extends ViewRecord
{
    protected static string $resource = CustomerResource::class;

    public function getTitle(): string
    {
        return $this->getRecord()->name;
    }

    protected function getHeaderActions(): array
    {
        return [
            CustomerResource::paymentAction()->after(fn () => $this->refreshFormData([])),
            CustomerResource::adjustmentAction(),
            CustomerResource::whatsappAction(),
            Action::make('regenerate')->label(__('admin.actions.new_link'))->icon(Heroicon::OutlinedArrowPath)->color('gray')
                ->requiresConfirmation()->modalDescription(__('admin.messages.new_link_desc'))
                ->action(function (Customer $record) {
                    $record->regenerateToken();
                    Notification::make()->success()->title(__('admin.messages.saved'))->send();
                }),
            EditAction::make()->color('gray'),
        ];
    }
}
