<?php

namespace App\Support;

use App\Enums\OrderStatus;
use App\Models\Order;

/**
 * The only data the public tracking link exposes (acceptance criterion: never the customer's phone or full
 * address). Whitelisted field by field — do not pass models to the public view.
 */
final class Tracking
{
    /** @return array<string, mixed> */
    public static function publicData(Order $order): array
    {
        $status = $order->status;
        $cancelled = $order->trashed(); // cancelled before pick-up: say so instead of "wrong link"
        $steps = [];
        foreach ([OrderStatus::New, OrderStatus::Assigned, OrderStatus::PickedUp, OrderStatus::OnTheWay, OrderStatus::Delivered] as $i => $s) {
            $col = $s->timestampColumn() ?? 'created_at';
            $steps[] = [
                'key' => $s->value,
                'label' => __('wassel.public.steps.'.$s->value),
                'at' => $order->{$col}?->setTimezone(Clock::TZ)->format('H:i'),
                'done' => self::rank($status) >= $i,
            ];
        }

        $driver = $cancelled ? null : $order->driver;
        $active = $status->isActive();
        $showMap = $status === OrderStatus::OnTheWay && $driver?->hasFreshLocation();
        $toPay = $order->amountToCollect();
        $final = $cancelled || in_array($status, [OrderStatus::Delivered, OrderStatus::Returned], true);

        return [
            'number' => $order->number,
            'status' => $cancelled ? 'cancelled' : $status->value,
            'status_label' => $cancelled ? __('wassel.public.cancelled_label') : $status->label(),
            'merchant' => $order->merchant?->name,
            'zone' => $order->zone?->name,
            'steps' => $steps,
            'driver' => $driver && $status !== OrderStatus::New ? [
                'first_name' => $driver->firstName(),
                'vehicle' => $driver->vehicle_type->label(),
                'phone' => $active ? $driver->phone : null,
            ] : null,
            'location' => $showMap ? [
                'lat' => round((float) $driver->last_lat, 4),   // ~10 m precision is enough for "approximate"
                'lng' => round((float) $driver->last_lng, 4),
                'at' => $driver->last_location_at?->toIso8601String(),
            ] : null,
            'amount_to_pay' => $final ? null : $toPay,
            // Once delivered/returned nothing is due any more (E2E: the page kept saying "amount to pay: 60 ₪").
            'amount_to_pay_label' => match (true) {
                $final => __('wassel.public.nothing_due'),
                $toPay > 0 => __('wassel.public.to_pay', ['amount' => Money::format($toPay)]),
                default => __('wassel.public.prepaid'),
            },
            'message' => $cancelled ? __('wassel.public.cancelled') : match ($status) {
                OrderStatus::Failed => __('wassel.public.failed', ['reason' => $order->failure_reason?->label() ?? '—']),
                OrderStatus::Returned => __('wassel.public.returned'),
                default => null,
            },
            'updated_at' => $order->updated_at?->toIso8601String(),
            'updated_at_label' => $order->updated_at?->setTimezone(Clock::TZ)->format('H:i'),
        ];
    }

    private static function rank(OrderStatus $s): int
    {
        return match ($s) {
            OrderStatus::New => 0,
            OrderStatus::Assigned, OrderStatus::Failed, OrderStatus::Returned => 1,
            OrderStatus::PickedUp => 2,
            OrderStatus::OnTheWay => 3,
            OrderStatus::Delivered => 4,
        };
    }
}
