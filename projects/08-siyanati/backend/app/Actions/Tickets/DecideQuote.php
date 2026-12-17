<?php

namespace App\Actions\Tickets;

use App\Enums\QuoteStatus;
use App\Enums\TicketStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Ticket;

/** Customer approves or rejects the price from the public tracking page (spec §3) — time is recorded on the quote. */
class DecideQuote
{
    public function __construct(private readonly ChangeStatus $status) {}

    public function handle(Ticket $ticket, int $quoteId, bool $approve, ?string $comment = null): Ticket
    {
        $quote = $ticket->quotes()->whereKey($quoteId)->first();
        if (! $quote || $quote->status !== QuoteStatus::Sent || $ticket->status !== TicketStatus::WaitingApproval) {
            throw new BusinessRuleException(__('siyanati.errors.quote_not_pending'), 'quote');
        }
        if ($ticket->quotes()->where('status', QuoteStatus::Sent->value)->latest('id')->value('id') !== $quote->id) {
            throw new BusinessRuleException(__('siyanati.errors.quote_not_pending'), 'quote');
        }
        $note = $comment ? mb_substr(trim(strip_tags($comment)), 0, 300) : null;

        return $this->status->handle(
            $ticket,
            $approve ? TicketStatus::Approved : TicketStatus::RejectedByCustomer,
            null,
            $note,
            true,
            ['via' => 'tracking_page'],
        )['ticket'];
    }
}
