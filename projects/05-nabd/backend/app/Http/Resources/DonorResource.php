<?php

namespace App\Http\Resources;

use App\Models\Donor;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** The donor's own profile (never returned to other donors). @mixin Donor */
class DonorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $count = $this->confirmedDonations()->count();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'gender' => $this->gender->value,
            'birth_year' => $this->birth_year,
            'blood_type' => $this->blood_type->value,
            'city' => $this->city,
            'lat' => $this->lat,
            'lng' => $this->lng,
            'available' => $this->available,
            'notify_radius_km' => $this->notify_radius_km,
            'last_donation_at' => $this->last_donation_at?->toDateString(),
            'last_donation_component' => $this->last_donation_component?->value,
            'eligibility' => EligibilityResource::payload($this->resource),
            'stats' => [
                'donations' => $count,
                'lives' => $count * Settings::get('lives_per_donation'),
            ],
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
