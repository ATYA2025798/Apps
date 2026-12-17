<?php

namespace App\Actions\Orders;

use App\Enums\FeePayer;
use App\Enums\OrderStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Address;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Support\Facades\DB;

/**
 * Creates an order for a merchant (from the merchant portal/API or by a dispatcher).
 * - The customer is found by phone (or created); a saved address is reused or a new descriptive one saved.
 * - The delivery fee comes from the merchant's agreed fee or the zone fee; the payer defaults to the merchant's setting.
 * - Idempotent by client_uuid: repeating the same request returns the existing order.
 */
class CreateOrder
{
    use RecordsEvents;

    /**
     * @param  array{client_uuid?: ?string, customer_phone: string, customer_name?: ?string, address_id?: ?int,
     *     zone_id?: ?int, address_description?: ?string, lat?: ?float, lng?: ?float,
     *     goods_value?: ?int, cod_amount?: ?int, fee_payer?: FeePayer|string|null, notes?: ?string}  $data  amounts in agorot
     * @return array{order: Order, created: bool}
     */
    public function handle(Merchant $merchant, array $data, ?User $actor = null): array
    {
        if (! empty($data['client_uuid'])) {
            $existing = Order::withTrashed()->where('client_uuid', $data['client_uuid'])->first();
            if ($existing) {
                if ($existing->merchant_id !== $merchant->id) {
                    throw new BusinessRuleException(__('wassel.errors.uuid_taken'), 'client_uuid');
                }

                return ['order' => $existing, 'created' => false];
            }
        }
        if (! $merchant->is_active) {
            throw new BusinessRuleException(__('wassel.errors.merchant_inactive'), 'merchant_id');
        }

        return DB::transaction(function () use ($merchant, $data, $actor) {
            $customer = Customer::withTrashed()->firstOrNew(['phone' => $data['customer_phone']]);
            // A merchant only "knows" customers he already delivered to (same rule as the lookup): he must not
            // rename another merchant's customer nor reuse that customer's saved addresses (E2E finding).
            $known = ! $customer->exists || ! $actor?->isMerchant()
                || Customer::query()->visibleTo($actor)->whereKey($customer->id)->exists();
            if (! $known && ! empty($data['address_id'])) {
                throw new BusinessRuleException(__('wassel.errors.address_not_customer'), 'address_id');
            }
            if (! $customer->exists || (! empty($data['customer_name']) && $known)) {
                $customer->name = ($data['customer_name'] ?? null) ?: ($customer->name ?: __('wassel.unnamed_customer'));
            }
            if ($customer->trashed()) {
                $customer->restore();
            }
            $customer->save();

            $address = $this->resolveAddress($customer, $data);
            $address->increment('uses_count', 1, ['last_used_at' => now()]);
            $zone = $address->zone;

            $payer = $data['fee_payer'] ?? null;
            $payer = $payer instanceof FeePayer ? $payer : ($payer ? FeePayer::from($payer) : $merchant->default_fee_payer);

            $order = Order::query()->create([
                'client_uuid' => $data['client_uuid'] ?? null,
                'merchant_id' => $merchant->id,
                'customer_id' => $customer->id,
                'address_id' => $address->id,
                'zone_id' => $zone->id,
                'goods_value' => max(0, (int) ($data['goods_value'] ?? 0)),
                'cod_amount' => max(0, (int) ($data['cod_amount'] ?? 0)),
                'delivery_fee' => $merchant->feeFor($zone),
                'fee_payer' => $payer,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor?->id,
            ]);
            $this->moveTo($order, OrderStatus::New, $actor);

            return ['order' => $order->refresh(), 'created' => true];
        });
    }

    private function resolveAddress(Customer $customer, array $data): Address
    {
        if (! empty($data['address_id'])) {
            $address = Address::query()->whereKey($data['address_id'])->where('customer_id', $customer->id)->first();
            if (! $address) {
                throw new BusinessRuleException(__('wassel.errors.address_not_customer'), 'address_id');
            }

            return $address;
        }

        $description = trim((string) ($data['address_description'] ?? ''));
        if ($description === '' || empty($data['zone_id'])) {
            throw new BusinessRuleException(__('wassel.errors.address_required'), 'address_description');
        }
        $zone = Zone::query()->active()->find($data['zone_id']);
        if (! $zone) {
            throw new BusinessRuleException(__('wassel.errors.zone_inactive'), 'zone_id');
        }

        // Same text in the same zone → reuse the saved address (and keep a newly supplied pin).
        $address = $customer->addresses()->getQuery()->where('zone_id', $zone->id)->where('description', $description)->first()
            ?? new Address(['customer_id' => $customer->id, 'zone_id' => $zone->id, 'description' => $description]);
        if (isset($data['lat'], $data['lng'])) {
            $address->lat = $data['lat'];
            $address->lng = $data['lng'];
        }
        $address->save();

        return $address;
    }
}
