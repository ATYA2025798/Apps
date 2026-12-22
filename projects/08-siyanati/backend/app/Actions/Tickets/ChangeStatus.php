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
 * The ticket state machine (spec §2, acceptance criterion "الانتقال بين الحالات محكوم").
 * Every status change in the system goes through here: dashboard, Kanban, API and the public quote page.
 *
 * Rules enforced:
 *  - only the moves listed in TicketStatus::next();
 *  - a technician may move only his own tickets and never to approved / rejected / delivered;
 *  - waiting_approval needs a quote that was sent to the customer;
 *  - approved / rejected_by_customer close the pending quote (customer on the tracking page, or staff by phone);
 *  - back to diagnosing reopens the invoice (the price will change); ready → repairing clears the ready time;
 *  - delivered needs an invoice paid in full; on delivery the lock code is wiped and the warranty starts.
 */
class ChangeStatus
{
    public function __construct(private readonly CustomerMessages $messages) {}

    /**
     * @param  array{warranty_days?: int|null, warranty_covers?: string|null, via?: string}  $options
     * @return array{ticket: Ticket, whatsapp: string|null}
     */
    public function handle(Ticket $ticket, TicketStatus $to, ?User $by, ?string $note = null, bool $isPublic = true, array $options = []): array
    {
        $ticket = DB::transaction(function () use ($ticket, $to, $by, $note, $isPublic, $options) {
            /** @var Ticket $ticket */
            $ticket = Ticket::query()->lockForUpdate()->findOrFail($ticket->id);
            $from = $ticket->status;

            if (! $from->canMoveTo($to)) {
                throw new BusinessRuleException(__('siyanati.errors.bad_transition', [
                    'from' => $from->label(), 'to' => $to->label(),
                ]), 'status');
            }
            if ($by && ! $by->isFrontDesk()) {
                if (! $by->isTechnician() || $ticket->technician_id !== $by->id) {
                    throw new BusinessRuleException(__('siyanati.errors.not_your_ticket'), 'status');
                }
                if (! $from->technicianMayMoveTo($to)) {
                    throw new BusinessRuleException(__('siyanati.errors.front_desk_only', ['to' => $to->label()]), 'status');
                }
            }

            $changes = ['status' => $to];
            match ($to) {
                TicketStatus::WaitingApproval => $this->requireSentQuote($ticket),
                TicketStatus::Approved, TicketStatus::RejectedByCustomer => $this->closeQuote($ticket, $to, $options['via'] ?? 'staff'),
                TicketStatus::Ready => $changes['ready_at'] = now(),
                TicketStatus::Delivered => $changes += $this->deliver($ticket, $from, $options),
                default => null,
            };

            if ($from === TicketStatus::Ready && $to === TicketStatus::Repairing) {
                $changes['ready_at'] = null;   // it was not ready after all
            }
            if ($to === TicketStatus::Diagnosing) {
                // a new price is coming: what was paid stays counted, the invoice can be revised again
                $ticket->invoice()->update(['paid_at' => null]);
            }
            $ticket->update($changes);
            $ticket->events()->create([
                'from_status' => $from, 'status' => $to, 'note' => $note ? trim($note) : null,
                'is_public' => $isPublic, 'user_id' => $by?->id,
                'actor' => ($options['via'] ?? null) === 'tracking_page' ? 'customer' : 'staff',
            ]);

            return $ticket->refresh();
        });

        return ['ticket' => $ticket, 'whatsapp' => $this->messages->linkFor($ticket)];
    }

    private function requireSentQuote(Ticket $ticket): void
    {
        if (! $ticket->quotes()->where('status', QuoteStatus::Sent->value)->exists()) {
            throw new BusinessRuleException(__('siyanati.errors.quote_required'), 'status');
        }
    }

    private function closeQuote(Ticket $ticket, TicketStatus $to, string $via): void
    {
        /** @var Quote|null $quote */
        $quote = $ticket->quotes()->where('status', QuoteStatus::Sent->value)->latest('id')->first();
        if (! $quote) {
            throw new BusinessRuleException(__('siyanati.errors.quote_required'), 'status');
        }
        $quote->update([
            'status' => $to === TicketStatus::Approved ? QuoteStatus::Approved : QuoteStatus::Rejected,
            'decided_at' => now(),
            'decided_via' => $via,
        ]);
    }

    /**
     * @param  array{warranty_days?: int|null, warranty_covers?: string|null}  $options
     * @return array<string, mixed>
     */
    private function deliver(Ticket $ticket, TicketStatus $from, array $options): array
    {
        $invoice = $ticket->invoice;
        if (! $invoice || ! $invoice->isPaid()) {
            throw new BusinessRuleException(__('siyanati.errors.invoice_unpaid'), 'status');
        }

        // Warranty only for a device we actually repaired (handed over from "ready").
        $days = (int) ($options['warranty_days'] ?? config('siyanati.warranty.days'));
        if ($from === TicketStatus::Ready && $days > 0 && ! $ticket->warranty()->exists()) {
            $ticket->warranty()->create([
                'device_id' => $ticket->device_id,
                'days' => $days,
                'covers' => $options['warranty_covers'] ?? config('siyanati.warranty.covers'),
                'starts_at' => now(),
                'ends_at' => now()->addDays($days),
            ]);
        }

        // Spec §3: the lock code is deleted automatically after hand-over.
        return ['delivered_at' => now(), 'lock_code' => null];
    }
}
