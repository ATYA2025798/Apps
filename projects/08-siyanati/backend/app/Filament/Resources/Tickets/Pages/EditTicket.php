<?php

namespace App\Filament\Resources\Tickets\Pages;

use App\Actions\Billing\IssueInvoice;
use App\Filament\Pages\IntakeWizard;
use App\Filament\Resources\Tickets\TicketResource;
use App\Models\Ticket;
use App\Models\User;
use App\Support\Money;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Exceptions\Halt;

class EditTicket extends EditRecord
{
    protected static string $resource = TicketResource::class;

    private int $depositBefore = 0;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (! empty($data['technician_id']) && ! User::query()->technicians()->whereKey($data['technician_id'])->exists()) {
            Notification::make()->danger()->title(__('siyanati.errors.not_a_technician'))->send();
            throw new Halt;
        }

        /** @var Ticket $ticket */
        $ticket = $this->getRecord();
        if (! IntakeWizard::hasLock($data['lock_type'] ?? $ticket->lock_type)) {
            $data['lock_code'] = null;
        }
        if (array_key_exists('deposit', $data)) {
            $this->depositBefore = $ticket->deposit;
            $data['deposit'] = (int) $data['deposit'];
            if ($data['deposit'] !== $ticket->deposit && $ticket->invoice?->isPaid()) {
                Notification::make()->danger()->title(__('siyanati.errors.deposit_locked'))->send();
                throw new Halt;
            }
        }

        return $data;
    }

    protected function afterSave(): void
    {
        /** @var Ticket $ticket */
        $ticket = $this->getRecord();
        if ($ticket->wasChanged('deposit')) {
            app(IssueInvoice::class)->sync($ticket);
            $ticket->events()->create([
                'from_status' => $ticket->status, 'status' => $ticket->status, 'user_id' => auth()->id(), 'actor' => 'staff', 'is_public' => false,
                'note' => __('siyanati.events.deposit_changed', ['from' => Money::format($this->depositBefore), 'to' => Money::format($ticket->deposit)], 'ar'),
            ]);
        }
    }

    protected function getRedirectUrl(): string
    {
        return TicketResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
