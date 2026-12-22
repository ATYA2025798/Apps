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
        return (string) $this->getRecord()->device?->title();
    }

    public function getSubheading(): string
    {
        return __('admin.resources.ticket.one').' '.$this->getRecord()->number;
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
                TicketActions::removePart(),
                TicketActions::addPhoto(),
                TicketActions::whatsapp(),
                TicketActions::receipt(),
                EditAction::make(),
            ]),
        ];
    }
}
