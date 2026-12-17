<?php

namespace App\Filament\Resources\Tickets\Pages;

use App\Filament\Resources\Tickets\TicketResource;
use App\Filament\Support\TicketActions;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

/** Ticket page: everything about one repair + the work actions (status, quote, parts, invoice, hand-over…). */
class ViewTicket extends ViewRecord
{
    protected static string $resource = TicketResource::class;

    public function getTitle(): string
    {
        return $this->getRecord()->number.' — '.$this->getRecord()->device?->title();
    }

    protected function getHeaderActions(): array
    {
        return [
            TicketActions::changeStatus(),
            TicketActions::sendQuote(),
            TicketActions::invoice(),
            TicketActions::deliver(),
            TicketActions::revealLock(),
            ActionGroup::make([
                TicketActions::recordDecision(),
                TicketActions::addPart(),
                TicketActions::addPhoto(),
                TicketActions::whatsapp(),
                TicketActions::receipt(),
                EditAction::make(),
            ]),
        ];
    }
}
