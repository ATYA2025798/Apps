<?php

namespace App\Http\Resources;

use App\Enums\Availability;
use App\Models\Pharmacy;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Public view of a pharmacy with an availability INDICATOR. Deliberately has no quantity, price or stock fields.
 *
 * @property array{pharmacy: Pharmacy, availability: Availability, distance_km: ?float} $resource
 */
class PublicPharmacyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $p = $this->resource['pharmacy'];

        return [
            'id' => $p->id,
            'name' => $p->name,
            'address' => $p->address,
            'district' => $p->district,
            'lat' => $p->lat,
            'lng' => $p->lng,
            'phone' => $p->phone,
            'working_hours' => $p->working_hours,
            'night_shift' => $p->night_shift,
            'availability' => $this->resource['availability']->value,
            'availability_label' => $this->resource['availability']->label(),
            'distance_km' => $this->resource['distance_km'],
        ];
    }
}
