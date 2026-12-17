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
            'role' => $this->roleEnum()?->value,
            'shop' => $this->shop ? [
                'id' => $this->shop->id,
                'name' => $this->shop->name,
                'phone' => $this->shop->phone,
                'address' => $this->shop->address,
                'base_currency' => $this->shop->base_currency,
                'has_owner_pin' => $this->shop->owner_pin_hash !== null,
            ] : null,
            'permissions' => [
                'view_reports' => $this->can('view-reports'),
                'view_cost' => $this->isOwner(),
                'adjust_stock' => $this->isOwner(),
                'sell_over_limit' => $this->isOwner(),
            ],
        ];
    }
}
