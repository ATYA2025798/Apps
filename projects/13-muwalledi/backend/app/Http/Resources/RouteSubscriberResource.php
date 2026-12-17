<?php

namespace App\Http\Resources;

use App\Models\Subscriber;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** A subscriber as the collector's route needs it (offline card). @mixin Subscriber */
class RouteSubscriberResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $last = $this->latestReading;

        return [
            'id' => $this->id,
            'account_no' => $this->account_no,
            'name' => $this->name,
            'phone' => $this->phone,
            'address' => $this->address,
            'lat' => $this->lat,
            'lng' => $this->lng,
            'line_id' => $this->line_id,
            'line_name' => $this->line?->name,
            'line_order' => $this->line?->route_order,
            'route_order' => $this->route_order,
            'category' => $this->category->value,
            'billing_type' => $this->billing_type->value,
            'contracted_amperes' => $this->contracted_amperes,
            'status' => $this->status->value,
            'meter' => $this->activeMeter ? ['id' => $this->activeMeter->id, 'serial' => $this->activeMeter->serial, 'digits' => $this->activeMeter->digits] : null,
            'last_reading' => $last ? ['value' => $last->value, 'read_at' => $last->read_at->toIso8601String(), 'flag' => $last->flag->value] : null,
            'balance_minor' => (int) ($this->balance_minor ?? $this->balance()),
            'open_bills' => (int) ($this->open_bills_count ?? 0),
            'pending_order' => $this->pending_order_type,
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
