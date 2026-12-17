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
            'email' => $this->email,
            'locale' => $this->locale,
            'roles' => $this->getRoleNames()->values(),
            'member_id' => $this->whenLoaded('member', fn () => $this->member?->id),
            'trainer_id' => $this->whenLoaded('trainer', fn () => $this->trainer?->id),
        ];
    }
}
