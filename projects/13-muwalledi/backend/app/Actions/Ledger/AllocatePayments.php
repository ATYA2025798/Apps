<?php

namespace App\Actions\Ledger;

use App\Enums\BillStatus;
use App\Models\Bill;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\Subscriber;
use Illuminate\Support\Facades\DB;

/**
 * Spec §3 «الدفعة تُطبق على أقدم فاتورة غير مدفوعة»: payments (oldest first) are applied to bills (oldest period first).
 * Allocations are recomputed for the whole subscriber so the result never depends on sync order;
 * whatever is left after the last bill stays as credit (negative ledger balance) and settles the next bill.
 */
class AllocatePayments
{
    public function handle(Subscriber $subscriber): void
    {
        DB::transaction(function () use ($subscriber) {
            $bills = Bill::query()->where('subscriber_id', $subscriber->id)
                ->join('billing_periods', 'billing_periods.id', '=', 'bills.billing_period_id')
                ->orderBy('billing_periods.ends_on')->orderBy('bills.id')
                ->select('bills.*')->lockForUpdate()->get();
            $payments = Payment::query()->where('subscriber_id', $subscriber->id)
                ->valid()->orderBy('paid_at')->orderBy('id')->get(['id', 'amount_minor']);

            PaymentAllocation::query()->whereIn('payment_id', Payment::query()->where('subscriber_id', $subscriber->id)->select('id'))->delete();

            $paid = array_fill_keys($bills->pluck('id')->all(), 0);
            $i = 0;
            $rows = [];
            foreach ($payments as $payment) {
                $left = $payment->amount_minor;
                while ($left > 0 && $i < $bills->count()) {
                    $bill = $bills[$i];
                    $room = $bill->amount_minor - $paid[$bill->id];
                    if ($room <= 0) {
                        $i++;

                        continue;
                    }
                    $take = min($room, $left);
                    $paid[$bill->id] += $take;
                    $left -= $take;
                    $rows[] = ['payment_id' => $payment->id, 'bill_id' => $bill->id, 'amount_minor' => $take, 'created_at' => now(), 'updated_at' => now()];
                }
            }
            foreach (array_chunk($rows, 500) as $chunk) {
                PaymentAllocation::query()->insert($chunk);
            }

            foreach ($bills as $bill) {
                $p = $paid[$bill->id];
                $status = $p >= $bill->amount_minor ? BillStatus::Paid : ($p > 0 ? BillStatus::Partial : BillStatus::Unpaid);
                if ($bill->paid_minor !== $p || $bill->status !== $status) {
                    Bill::query()->whereKey($bill->id)->update(['paid_minor' => $p, 'status' => $status->value, 'updated_at' => now()]);
                }
            }
        });
    }
}
