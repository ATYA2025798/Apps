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
            'pharmacy' => $this->whenLoaded('pharmacy', fn () => $this->pharmacy ? [
                'id' => $this->pharmacy->id,
                'name' => $this->pharmacy->name,
                'district' => $this->pharmacy->district,
                'lat' => $this->pharmacy->lat,
                'lng' => $this->pharmacy->lng,
                'public_listing' => $this->pharmacy->public_listing,
            ] : null),
        ];
    }
}
