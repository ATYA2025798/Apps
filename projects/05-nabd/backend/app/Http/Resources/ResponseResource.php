<?php

namespace App\Http\Resources;

use App\Models\RequestResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A donor's response. Hospital staff see the donor's name and phone only because the donor accepted
 * (declined responses hide them).
 *
 * @mixin RequestResponse
 */
class ResponseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $showContact = $request->user()?->isDonor() === false && $this->status->value !== 'declined';

        return [
            'id' => $this->id,
            'request_id' => $this->blood_request_id,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'accepted_at' => $this->accepted_at?->toIso8601String(),
            'arrived_at' => $this->arrived_at?->toIso8601String(),
            'donated_at' => $this->donated_at?->toIso8601String(),
            'no_show_at' => $this->no_show_at?->toIso8601String(),
            'declined_at' => $this->declined_at?->toIso8601String(),
            'released_at' => $this->released_at?->toIso8601String(),
            'donor' => $this->when($showContact, fn () => [
                'id' => $this->donor->id,
                'name' => $this->donor->name,
                'phone' => $this->donor->phone,
                'blood_type' => $this->donor->blood_type->value,
            ]),
        ];
    }
}
