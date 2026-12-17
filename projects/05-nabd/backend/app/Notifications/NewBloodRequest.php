<?php

namespace App\Notifications;

use App\Models\BloodRequest;

/** A compatible, nearby, verified request needs you. */
class NewBloodRequest extends NabdNotification
{
    public function __construct(public BloodRequest $request, public ?float $distanceKm) {}

    protected function kind(): string
    {
        return 'new_request';
    }

    protected function requestId(): ?int
    {
        return $this->request->id;
    }

    protected function params(): array
    {
        return [
            'type' => $this->request->blood_type->value,
            'hospital' => $this->request->hospital->name,
            'units' => $this->request->unitsRemaining(),
            'urgency' => $this->request->urgency->label(),
        ];
    }
}
