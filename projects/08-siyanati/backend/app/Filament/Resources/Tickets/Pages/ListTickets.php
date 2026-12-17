<?php

namespace App\Filament\Resources\Tickets\Pages;

use App\Filament\Pages\IntakeWizard;
use App\Filament\Resources\Tickets\TicketResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListTickets extends ListRecords
{
    protected static string $resource = TicketResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('intake')->label(__('admin.wizard.title'))->icon(Heroicon::OutlinedPlusCircle)
                ->visible(fn () => IntakeWizard::canAccess())->url(fn () => IntakeWizard::getUrl()),
        ];
    }
}
