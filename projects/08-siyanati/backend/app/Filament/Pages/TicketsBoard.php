<?php

namespace App\Filament\Pages;

use App\Enums\TicketStatus;
use App\Filament\Resources\Tickets\TicketResource;
use App\Filament\Support\TicketActions;
use App\Models\Ticket;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;

/**
 * Spec §5 "Tickets Kanban": one column per open status. Cards move with buttons for the allowed next statuses
 * or by drag-and-drop — both call the same state machine (ChangeStatus), so illegal moves are refused.
 * Moves that need input (quote, customer answer, hand-over) open the ticket page instead. Refreshes every 20 s.
 */
class TicketsBoard extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedViewColumns;

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.tickets-board';

    protected Width|string|null $maxContentWidth = Width::Full;

    #[Url]
    public string $search = '';

    #[Url]
    public bool $mine = false;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.workshop');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.kanban.title');
    }

    public function getTitle(): string
    {
        return __('admin.kanban.title');
    }

    public static function canAccess(): bool
    {
        $u = auth()->user();

        return (bool) $u && ($u->isFrontDesk() || $u->isTechnician());
    }

    /** @return list<TicketStatus> */
    public function columns(): array
    {
        return array_values(array_filter(TicketStatus::cases(), fn (TicketStatus $s) => $s !== TicketStatus::Delivered));
    }

    /** @return Collection<string, Collection<int, Ticket>> */
    public function tickets(): Collection
    {
        $u = auth()->user();
        $q = Ticket::query()->visibleTo($u)->open()->with(['device', 'customer', 'technician'])->byPriority();
        if ($this->mine || $u->isTechnician()) {
            $q->where('technician_id', $u->id);
        }
        $s = trim($this->search);
        if ($s !== '') {
            $q->where(fn (Builder $w) => $w->where('number', 'like', "%{$s}%")
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%"))
                ->orWhereHas('device', fn ($d) => $d->where('model', 'like', "%{$s}%")->orWhere('brand', 'like', "%{$s}%")->orWhere('imei', 'like', "%{$s}%")));
        }

        return $q->limit(400)->get()->groupBy(fn (Ticket $record) => $record->status->value);
    }

    /** Buttons on a card: simple moves only. @return array<string, string> */
    public function cardMoves(Ticket $ticket): array
    {
        return TicketActions::simpleNext($ticket);
    }

    public function move(int $ticketId, string $to): void
    {
        $ticket = Ticket::query()->visibleTo(auth()->user())->findOrFail($ticketId);
        $this->authorize('work', $ticket);
        $status = TicketStatus::tryFrom($to);
        if (! $status) {
            return;
        }
        if (! array_key_exists($to, $this->cardMoves($ticket))) {
            if ($ticket->status->canMoveTo($status)) {
                // needs a form (quote / customer answer / hand-over): continue on the ticket page
                $this->redirect(TicketResource::getUrl('view', ['record' => $ticket]));

                return;
            }
            Notification::make()->danger()->title(__('siyanati.errors.bad_transition', ['from' => $ticket->status->label(), 'to' => $status->label()]))->send();

            return;
        }
        TicketActions::move($ticket, $status, halt: false);
    }

    protected function getViewData(): array
    {
        return ['columns' => $this->columns(), 'tickets' => $this->tickets()];
    }
}
