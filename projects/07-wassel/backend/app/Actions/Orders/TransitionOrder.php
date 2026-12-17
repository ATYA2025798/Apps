<?php

namespace App\Actions\Orders;

use App\Actions\Drivers\SyncDriverStatus;
use App\Actions\Settlements\DriverCustody;
use App\Enums\FailureReason;
use App\Enums\OrderStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * A driver moves an order one step: picked_up → on_the_way → delivered | failed (spec §6 "تغيير الحالة بخطوات").
 *
 * - delivered: requires the recipient's name and the cash collected; creates the proof; the order enters the
 *   driver's open settlement (custody) with his commission.
 * - failed: requires a reason from the list; on the 2nd failed attempt the order becomes "returned" and the
 *   merchant is charged the return fee (spec §3).
 * - Idempotent by client_uuid (the app's offline outbox may send the same update twice).
 */
class TransitionOrder
{
    use RecordsEvents;

    public function __construct(private SyncDriverStatus $sync, private DriverCustody $custody, private ReturnOrder $return) {}

    /**
     * @param  array{client_uuid?: ?string, reason?: FailureReason|string|null, note?: ?string, lat?: ?float, lng?: ?float,
     *     photo_path?: ?string, recipient_name?: ?string, collected_amount?: ?int, happened_at?: ?string}  $data
     * @return array{order: Order, replayed: bool}
     */
    public function handle(Order $order, OrderStatus $to, User $actor, array $data = []): array
    {
        if (! empty($data['client_uuid'])) {
            $seen = OrderEvent::query()->where('client_uuid', $data['client_uuid'])->first();
            if ($seen) {
                if ($seen->order_id !== $order->id) {
                    throw new BusinessRuleException(__('wassel.errors.uuid_taken'), 'client_uuid');
                }

                return ['order' => $order->refresh(), 'replayed' => true];
            }
        }

        if (! in_array($to, $order->status->driverNext(), true)) {
            throw new BusinessRuleException(__('wassel.errors.bad_transition', [
                'from' => $order->status->label(), 'to' => $to->label(),
            ]), 'status');
        }

        $meta = [
            'client_uuid' => $data['client_uuid'] ?? null,
            'note' => $data['note'] ?? null,
            'lat' => $data['lat'] ?? null,
            'lng' => $data['lng'] ?? null,
            'photo_path' => $data['photo_path'] ?? null,
            'happened_at' => $this->happenedAt($data['happened_at'] ?? null),
        ];

        return DB::transaction(function () use ($order, $to, $actor, $data, $meta) {
            match ($to) {
                OrderStatus::Delivered => $this->deliver($order, $actor, $data, $meta),
                OrderStatus::Failed => $this->fail($order, $actor, $data, $meta),
                default => $this->moveTo($order, $to, $actor, $meta),
            };
            if ($to !== OrderStatus::OnTheWay) {
                $this->stopTrackingIfIdle($order);
            }
            if ($order->driver) {
                $this->sync->handle($order->driver);
            }

            return ['order' => $order->refresh(), 'replayed' => false];
        });
    }

    private function deliver(Order $order, User $actor, array $data, array $meta): void
    {
        $recipient = trim((string) ($data['recipient_name'] ?? ''));
        if ($recipient === '') {
            throw new BusinessRuleException(__('wassel.errors.recipient_required'), 'recipient_name');
        }
        $expected = $order->amountToCollect();
        $collected = isset($data['collected_amount']) ? (int) $data['collected_amount'] : $expected;
        if ($collected < 0) {
            throw new BusinessRuleException(__('wassel.errors.amount_negative'), 'collected_amount');
        }
        if ($collected !== $expected && trim((string) ($data['note'] ?? '')) === '') {
            throw new BusinessRuleException(__('wassel.errors.amount_mismatch_note', [
                'expected' => Money::format($expected),
            ]), 'note');
        }

        $order->collected_amount = $collected;
        $order->driver_commission = Money::percent($order->delivery_fee, (int) $order->driver?->commission_percent);
        $this->moveTo($order, OrderStatus::Delivered, $actor, $meta);
        $order->proof()->updateOrCreate([], ['recipient_name' => $recipient, 'photo_path' => $meta['photo_path']]);
        $this->custody->attach($order);
    }

    private function fail(Order $order, User $actor, array $data, array $meta): void
    {
        $reason = $data['reason'] ?? null;
        $reason = $reason instanceof FailureReason ? $reason : FailureReason::tryFrom((string) $reason);
        if (! $reason) {
            throw new BusinessRuleException(__('wassel.errors.reason_required'), 'reason');
        }
        if ($reason === FailureReason::Other && trim((string) ($data['note'] ?? '')) === '') {
            throw new BusinessRuleException(__('wassel.errors.note_required_other'), 'note');
        }

        $order->attempts++;
        $order->failure_reason = $reason;
        $this->moveTo($order, OrderStatus::Failed, $actor, $meta + ['reason' => $reason]);

        if ($order->attempts >= (int) config('wassel.max_attempts')) {
            $this->return->handle($order, null, __('wassel.events.auto_returned', ['n' => $order->attempts]));
        }
    }

    /** Offline updates carry the device time; never accept a time in the future or older than 3 days. */
    private function happenedAt(?string $value): CarbonImmutable
    {
        $now = CarbonImmutable::now();
        if (! $value) {
            return $now;
        }
        $t = CarbonImmutable::parse($value)->utc();

        return $t->gt($now) || $t->lt($now->subDays(3)) ? $now : $t;
    }

    /** Spec §3 / acceptance: tracking stops automatically outside on_the_way. */
    private function stopTrackingIfIdle(Order $order): void
    {
        $driver = $order->driver;
        if ($driver && ! $driver->orders()->where('status', OrderStatus::OnTheWay)->exists()) {
            // Query update: the loaded driver instance may be older than the last location ping.
            $driver->newQuery()->whereKey($driver->id)->update(['last_lat' => null, 'last_lng' => null, 'last_location_at' => null]);
            $driver->forceFill(['last_lat' => null, 'last_lng' => null, 'last_location_at' => null])->syncOriginal();
        }
    }
}
