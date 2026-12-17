<?php

namespace App\Actions\Billing;

use App\Enums\PaymentMethod;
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
            if ($invoice->exists && $invoice->isPaid()) {
                throw new BusinessRuleException(__('siyanati.errors.invoice_locked'), 'invoice');
            }
            $parts = $ticket->partsTotal();
            if ($discount > $labor + $parts) {
                throw new BusinessRuleException(__('siyanati.errors.discount_too_big'), 'discount');
            }
            $total = $labor + $parts - $discount;
            $deposit = $ticket->deposit;
            $already = (int) $invoice->amount_paid;
            $paid = $already + ($payment ?? 0);
            $due = max(0, $total - $deposit);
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

            return $invoice->refresh();
        });
    }
}
