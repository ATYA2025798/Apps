<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'locale' => $this->locale,
            'roles' => $this->getRoleNames()->values(),
            'driver' => $this->whenLoaded('driver', fn () => $this->driver ? [
                'id' => $this->driver->id,
                'name' => $this->driver->name,
                'status' => $this->driver->status->value,
                'vehicle_type' => $this->driver->vehicle_type->value,
                'vehicle_label' => $this->driver->vehicle_type->label(),
                'commission_percent' => $this->driver->commission_percent,
            ] : null),
            'merchant' => $this->whenLoaded('merchant', fn () => $this->merchant ? [
                'id' => $this->merchant->id,
                'name' => $this->merchant->name,
            ] : null),
        ];
    }
}
