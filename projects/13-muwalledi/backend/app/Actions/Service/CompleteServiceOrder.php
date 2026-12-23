<?php

namespace App\Actions\Service;

use App\Actions\Ledger\PostEntry;
use App\Enums\LedgerType;
use App\Enums\ServiceOrderStatus;
use App\Enums\ServiceOrderType;
use App\Enums\SubscriberStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\ServiceOrder;
use App\Models\Subscriber;
use App\Models\User;
use App\Notifications\PowerChanged;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/** Field completion of a service order. Disconnect → subscriber disconnected; reconnect → active + reconnect fee entry. Idempotent. */
class CompleteServiceOrder
{
    public function __construct(private PostEntry $ledger) {}

    public function handle(ServiceOrder $order, User $by, ?CarbonInterface $doneAt = null, ?string $notes = null): ServiceOrder
    {
        if ($order->status === ServiceOrderStatus::Done) {
            return $order;
        }
        if ($order->status === ServiceOrderStatus::Cancelled) {
            throw new BusinessRuleException(__('muwalledi.errors.order_cancelled'), 'service_order');
        }

        return DB::transaction(function () use ($order, $by, $doneAt, $notes) {
            $subscriber = $order->subscriber;
            $order->update([
                'status' => ServiceOrderStatus::Done,
                'done_at' => $doneAt ?? now(),
                'done_by' => $by->id,
                'notes' => $notes ?? $order->notes,
            ]);

            if ($order->type === ServiceOrderType::Disconnect) {
                $subscriber->update(['status' => SubscriberStatus::Disconnected]);
            } else {
                $subscriber->update(['status' => SubscriberStatus::Active]);
                if ($order->fee_minor > 0) {
                    $this->ledger->handle($subscriber, LedgerType::ReconnectFee, $order->fee_minor, $order, __('muwalledi.ledger.reconnect_fee'), $by->id);
                }
            }
            $subscriber->user?->notify(new PowerChanged($order));

            return $order->refresh();
        });
    }

    /** He paid everything before the collector arrived: a cut that was ordered while he owed money is no longer due. */
    public function cancelPaidDisconnects(Subscriber $subscriber): void
    {
        if ($subscriber->balance() > 0) {
            return;
        }
        $pending = $subscriber->serviceOrders()->where('type', ServiceOrderType::Disconnect->value)
            ->where('status', ServiceOrderStatus::Pending->value)->get();
        foreach ($pending as $order) {
            $owedThen = (int) $subscriber->ledgerEntries()->where('created_at', '<=', $order->created_at)->sum('amount_minor');
            if ($owedThen > 0) {
                $order->update(['status' => ServiceOrderStatus::Cancelled, 'notes' => __('muwalledi.disconnect.cancelled_paid')]);
            }
        }
    }

    public function cancel(ServiceOrder $order, User $admin): ServiceOrder
    {
        if (! $admin->isAdmin()) {
            throw new BusinessRuleException(__('muwalledi.errors.admin_only'));
        }
        if ($order->status !== ServiceOrderStatus::Pending) {
            throw new BusinessRuleException(__('muwalledi.errors.order_not_pending'), 'service_order');
        }
        $order->update(['status' => ServiceOrderStatus::Cancelled]);

        return $order;
    }
}
