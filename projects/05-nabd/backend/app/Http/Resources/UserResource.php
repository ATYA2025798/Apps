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
            'hospital' => $this->hospital_id ? [
                'id' => $this->hospital_id,
                'name' => $this->hospital?->name,
                'verified' => (bool) $this->hospital?->isVerified(),
            ] : null,
            'has_donor_profile' => $this->isDonor() ? $this->donor()->exists() : false,
        ];
    }
}
