<?php

namespace App\Actions\Service;

use App\Enums\ServiceOrderStatus;
use App\Enums\ServiceOrderType;
use App\Enums\SubscriberStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\ServiceOrder;
use App\Models\Setting;
use App\Models\Subscriber;
use App\Models\User;
use App\Notifications\ServiceOrderAssigned;

/**
 * Admin approval of a disconnect (subscriber must be active) or a reconnect («الوصل بعد السداد»: subscriber disconnected
 * and balance ≤ 0). Assigned to the line's collector. One pending order per subscriber and type.
 */
class CreateServiceOrder
{
    public function handle(Subscriber $subscriber, ServiceOrderType $type, User $admin, ?string $reason = null, ?int $feeMinor = null): ServiceOrder
    {
        if (! $admin->isAdmin()) {
            throw new BusinessRuleException(__('muwalledi.errors.admin_only'));
        }
        $pending = $subscriber->serviceOrders()->where('type', $type->value)->where('status', ServiceOrderStatus::Pending->value)->first();
        if ($pending) {
            return $pending;
        }

        if ($type === ServiceOrderType::Disconnect && $subscriber->status !== SubscriberStatus::Active) {
            throw new BusinessRuleException(__('muwalledi.errors.disconnect_not_active'), 'subscriber_id');
        }
        if ($type === ServiceOrderType::Reconnect) {
            if ($subscriber->status !== SubscriberStatus::Disconnected) {
                throw new BusinessRuleException(__('muwalledi.errors.reconnect_not_disconnected'), 'subscriber_id');
            }
            if ($subscriber->balance() > 0) {
                throw new BusinessRuleException(__('muwalledi.errors.reconnect_unpaid', ['amount' => Setting::currency()->format($subscriber->balance())]), 'subscriber_id');
            }
        }

        $order = ServiceOrder::query()->create([
            'subscriber_id' => $subscriber->id,
            'type' => $type,
            'reason' => $reason,
            'status' => ServiceOrderStatus::Pending,
            'assigned_to' => $subscriber->line?->collector_id,
            'approved_by' => $admin->id,
            'fee_minor' => $type === ServiceOrderType::Reconnect ? max(0, $feeMinor ?? Setting::int('reconnect_fee')) : 0,
        ]);
        $order->assignee?->notify(new ServiceOrderAssigned($order));

        return $order;
    }
}
