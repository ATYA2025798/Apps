<?php

namespace App\Actions\Billing;

use App\Enums\PaymentMethod;
use App\Enums\QuoteStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Invoice;
use App\Models\Ticket;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

/**
 * Create or update the ticket's invoice: labor + parts used − discount; the intake deposit is deducted;
 * recording a payment that covers the remainder marks it paid (required for hand-over, spec §3).
 * `$payment` is the money received NOW ("المدفوع الآن"): it is added to what was already paid, so a partial
 * payment followed by the rest settles the invoice. All amounts in agorot.
 * When the new total is below what was already paid (cannot repair, a line removed), the difference goes back to the
 * customer: `amount_paid` drops to what is due and the refund is written on the internal timeline with the user's name.
 */
class IssueInvoice
{
    public function handle(Ticket $ticket, int $labor, int $discount = 0, ?int $payment = null, ?PaymentMethod $method = null, ?User $by = null): Invoice
    {
        if (! $ticket->status->isOpen()) {
            throw new BusinessRuleException(__('siyanati.errors.ticket_closed'), 'status');
        }
        if ($labor < 0 || $discount < 0 || ($payment !== null && $payment < 0)) {
            throw new BusinessRuleException(__('siyanati.errors.negative_amount'), 'labor');
        }

        return DB::transaction(function () use ($ticket, $labor, $discount, $payment, $method, $by) {
            $invoice = $ticket->invoice()->lockForUpdate()->first() ?? new Invoice(['ticket_id' => $ticket->id]);
            if ($invoice->exists && $invoice->isPaid() && ! $ticket->status->goesBackUnrepaired()) {
                throw new BusinessRuleException(__('siyanati.errors.invoice_locked'), 'invoice');
            }
            $parts = $ticket->partsTotal();
            if ($discount > $labor + $parts) {
                throw new BusinessRuleException(__('siyanati.errors.discount_too_big'), 'discount');
            }
            $total = $labor + $parts - $discount;
            $deposit = $ticket->deposit;
            $already = (int) $invoice->amount_paid;
            $due = max(0, $total - $deposit);
            $refund = ($payment ?? 0) === 0 ? max(0, $already - $due) : 0;
            $paid = $already + ($payment ?? 0) - $refund;
            if ($paid > $due) {
                throw new BusinessRuleException(__('siyanati.errors.overpayment', ['due' => Money::format(max(0, $due - $already))]), 'amount_paid');
            }
            if (($payment ?? 0) > 0 && $method === null && $invoice->payment_method === null) {
                throw new BusinessRuleException(__('siyanati.errors.method_required'), 'payment_method');
            }
            $remaining = $due - $paid;

            $invoice->fill([
                'labor' => $labor, 'parts_total' => $parts, 'discount' => $discount, 'total' => $total,
                'deposit' => $deposit, 'amount_paid' => $paid, 'remaining' => $remaining,
                'currency' => $ticket->currency,
                'payment_method' => $method ?? $invoice->payment_method ?? ($remaining === 0 ? PaymentMethod::Cash : null),
                'paid_at' => $remaining === 0 ? now() : null,
                'issued_by' => $invoice->issued_by ?? $by?->id,
            ])->save();
            $ticket->touch();
            if ($refund > 0) {
                $ticket->events()->create([
                    'from_status' => $ticket->status, 'status' => $ticket->status, 'user_id' => $by?->id, 'actor' => 'staff', 'is_public' => false,
                    'note' => __('siyanati.events.refunded', ['amount' => Money::format($refund, $ticket->currency)], 'ar'),
                ]);
            }

            return $invoice->refresh();
        });
    }

    /**
     * A part was added or removed (or the deposit corrected) after the invoice was opened. The customer approved one
     * price that includes the parts, so the difference moves between "parts" and "labor" and the total stays what he
     * agreed to; without an approved quote the total follows the parts. A paid invoice never changes its total.
     */
    public function sync(Ticket $ticket): void
    {
        $invoice = $ticket->invoice()->lockForUpdate()->first();
        if (! $invoice) {
            return;
        }
        $parts = $ticket->partsTotal();
        $labor = $invoice->labor - ($parts - $invoice->parts_total);
        if ($invoice->isPaid() && $labor < 0) {
            throw new BusinessRuleException(__('siyanati.errors.part_above_paid'), 'part_id');
        }
        if (! $invoice->isPaid() && ! $ticket->quotes()->where('status', QuoteStatus::Approved->value)->exists()) {
            $labor = $invoice->labor;
        }
        $labor = max(0, $labor);
        $discount = min($invoice->discount, $labor + $parts);
        $total = $labor + $parts - $discount;
        $invoice->update([
            'labor' => $labor, 'parts_total' => $parts, 'discount' => $discount, 'total' => $total, 'deposit' => $ticket->deposit,
            'remaining' => max(0, $total - $ticket->deposit - $invoice->amount_paid),
        ]);
        $ticket->unsetRelation('invoice');
    }
}
