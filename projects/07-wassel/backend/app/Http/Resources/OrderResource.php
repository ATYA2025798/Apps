<?php

namespace App\Http\Resources;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An order as the driver app and the merchant API see it. Amounts are integer agorot (currency ILS).
 *
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $forMerchant = $user?->isMerchant() ?? false;

        return [
            'id' => $this->id,
            'number' => $this->number,
            'client_uuid' => $this->client_uuid,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'next_statuses' => $forMerchant ? [] : array_map(fn ($s) => $s->value, $this->status->driverNext()),
            'currency' => $this->currency,
            'goods_value' => $this->goods_value,
            'cod_amount' => $this->cod_amount,
            'delivery_fee' => $this->delivery_fee,
            'fee_payer' => $this->fee_payer->value,
            'amount_to_collect' => $this->amountToCollect(),
            'collected_amount' => $this->collected_amount,
            'return_fee' => $this->return_fee,
            'driver_commission' => $forMerchant ? null : $this->driver_commission,
            'attempts' => $this->attempts,
            'failure_reason' => $this->failure_reason?->value,
            'failure_reason_label' => $this->failure_reason?->label(),
            'notes' => $this->notes,
            'merchant' => [
                'id' => $this->merchant_id,
                'name' => $this->merchant?->name,
                'phone' => $this->merchant?->phone,
                'pickup_address' => $this->merchant?->pickup_address,
            ],
            'customer' => [
                'name' => $this->customer?->name,
                'phone' => $this->customer?->phone,
            ],
            'address' => [
                'id' => $this->address_id,
                'description' => $this->address?->description,
                'zone' => $this->zone?->name,
                'lat' => $this->address?->lat,
                'lng' => $this->address?->lng,
                'maps_url' => $this->address?->mapsUrl(),
            ],
            'driver' => $this->driver ? ['id' => $this->driver->id, 'name' => $this->driver->name] : null,
            'tracking_url' => $forMerchant ? $this->trackingUrl() : null,
            'proof' => $this->whenLoaded('proof', fn () => $this->proof ? ['recipient_name' => $this->proof->recipient_name, 'has_photo' => $this->proof->photo_path !== null] : null),
            'events' => OrderEventResource::collection($this->whenLoaded('events')),
            'timestamps' => [
                'created_at' => $this->created_at?->toIso8601String(),
                'assigned_at' => $this->assigned_at?->toIso8601String(),
                'picked_up_at' => $this->picked_up_at?->toIso8601String(),
                'on_the_way_at' => $this->on_the_way_at?->toIso8601String(),
                'delivered_at' => $this->delivered_at?->toIso8601String(),
                'failed_at' => $this->failed_at?->toIso8601String(),
                'returned_at' => $this->returned_at?->toIso8601String(),
            ],
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
