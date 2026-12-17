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
            'role_label' => $this->roleEnum()?->label(),
            'subscriber_id' => $this->when($this->isSubscriber(), fn () => $this->subscriber?->id),
            'lines' => $this->when($this->isCollector(), fn () => $this->lines()->orderBy('route_order')->get(['id', 'name', 'area'])),
        ];
    }
}
