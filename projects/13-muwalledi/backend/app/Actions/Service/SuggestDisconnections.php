<?php

namespace App\Actions\Service;

use App\Enums\ServiceOrderStatus;
use App\Enums\ServiceOrderType;
use App\Enums\SubscriberStatus;
use App\Models\Bill;
use App\Models\Setting;
use App\Models\Subscriber;
use App\Support\LocalTime;
use Illuminate\Database\Eloquent\Builder;

/**
 * Spec §3 «القطع»: active subscribers whose debit balance > threshold, or with an unpaid/partial bill overdue > N days,
 * that have no pending disconnect order yet. The admin approves each suggestion (CreateServiceOrder).
 */
class SuggestDisconnections
{
    /** @return Builder<Subscriber> rows carry balance_minor + oldest_overdue_due_date */
    public function query(): Builder
    {
        $threshold = Setting::int('disconnect_balance_threshold');
        $cutoff = LocalTime::today()->subDays(Setting::int('disconnect_overdue_days'))->toDateString();

        $oldestOverdue = Bill::query()->selectRaw('MIN(due_date)')
            ->whereColumn('bills.subscriber_id', 'subscribers.id')->open()
            ->whereDate('due_date', '<', $cutoff);

        return Subscriber::query()
            ->select('subscribers.*')
            ->withBalance()
            ->addSelect(['oldest_overdue_due_date' => $oldestOverdue])
            ->where('status', SubscriberStatus::Active->value)
            ->whereDoesntHave('serviceOrders', fn ($q) => $q->where('type', ServiceOrderType::Disconnect->value)
                ->where('status', ServiceOrderStatus::Pending->value))
            ->where(function ($q) use ($threshold, $oldestOverdue) {
                $q->whereRaw('(SELECT COALESCE(SUM(amount_minor),0) FROM ledger_entries WHERE ledger_entries.subscriber_id = subscribers.id) > ?', [$threshold])
                    ->orWhereExists($oldestOverdue->toBase()->select('id'));
            });
    }

    /** Reason text for one suggested row. */
    public function reason(Subscriber $s): string
    {
        $parts = [];
        if ((int) $s->balance_minor > Setting::int('disconnect_balance_threshold')) {
            $parts[] = __('muwalledi.disconnect.reason_balance', ['amount' => Setting::currency()->format((int) $s->balance_minor)]);
        }
        if ($s->oldest_overdue_due_date) {
            $parts[] = __('muwalledi.disconnect.reason_overdue', ['date' => substr((string) $s->oldest_overdue_due_date, 0, 10)]);
        }

        return implode(__('muwalledi.list_separator'), $parts);
    }
}
