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
        $doctor = $this->isDoctor() ? $this->doctor : null;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'locale' => $this->locale,
            'roles' => $this->getRoleNames()->values(),
            'clinic' => $this->clinic_id ? ['id' => $this->clinic_id, 'name' => $this->clinic?->name] : null,
            'doctor' => $doctor ? ['id' => $doctor->id, 'name' => $doctor->displayName(), 'room' => $doctor->room] : null,
        ];
    }
}
