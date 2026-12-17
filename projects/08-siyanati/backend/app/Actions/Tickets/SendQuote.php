<?php

namespace App\Actions\Tickets;

use App\Enums\QuoteStatus;
use App\Enums\TicketStatus;
use App\Exceptions\BusinessRuleException;
use App\Messaging\CustomerMessages;
use App\Models\Quote;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Diagnosis done → price offer for the customer. Moves the ticket diagnosing → waiting_approval (or replaces the
 * pending offer when it is already waiting) and returns the wa.me link with the tracking page.
 */
class SendQuote
{
    public function __construct(private readonly ChangeStatus $status) {}

    /**
     * @param  list<array{description: string, qty: int|string, unit_price: int}>  $items  unit_price in agorot
     * @return array{quote: Quote, ticket: Ticket, whatsapp: string|null}
     */
    public function handle(Ticket $ticket, array $items, ?User $by, ?string $note = null): array
    {
        $items = array_values(array_filter(array_map(fn ($i) => [
            'description' => trim((string) ($i['description'] ?? '')),
            'qty' => max(1, (int) ($i['qty'] ?? 1)),
            'unit_price' => max(0, (int) ($i['unit_price'] ?? 0)),
        ], $items), fn ($i) => $i['description'] !== ''));
        if ($items === []) {
            throw new BusinessRuleException(__('siyanati.errors.quote_empty'), 'items');
        }
        if (! in_array($ticket->status, [TicketStatus::Diagnosing, TicketStatus::WaitingApproval], true)) {
            throw new BusinessRuleException(__('siyanati.errors.quote_wrong_status'), 'status');
        }
        if ($by && ! $by->isFrontDesk() && $ticket->technician_id !== $by->id) {
            throw new BusinessRuleException(__('siyanati.errors.not_your_ticket'), 'status');
        }

        return DB::transaction(function () use ($ticket, $items, $by, $note) {
            // A revised offer replaces the one still pending.
            $ticket->quotes()->where('status', QuoteStatus::Sent->value)
                ->update(['status' => QuoteStatus::Rejected->value, 'decided_at' => now(), 'decided_via' => 'superseded']);

            $quote = $ticket->quotes()->create([
                'items' => $items, 'total' => Quote::totalOf($items), 'currency' => $ticket->currency,
                'note' => $note, 'status' => QuoteStatus::Sent, 'sent_at' => now(), 'created_by' => $by?->id,
            ]);

            if ($ticket->status === TicketStatus::Diagnosing) {
                $r = $this->status->handle($ticket, TicketStatus::WaitingApproval, $by, $note);
            } else {
                $ticket->events()->create(['from_status' => $ticket->status, 'status' => $ticket->status, 'note' => __('siyanati.events.quote_revised', [], 'ar'), 'is_public' => true, 'user_id' => $by?->id]);
                $r = ['ticket' => $ticket->refresh(), 'whatsapp' => app(CustomerMessages::class)->linkFor($ticket)];
            }

            return ['quote' => $quote, 'ticket' => $r['ticket'], 'whatsapp' => $r['whatsapp']];
        });
    }
}
