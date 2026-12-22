<?php

namespace App\Notifications;

use App\Enums\BloodType;
use App\Models\BloodRequest;
use DateTimeInterface;

/** A compatible, nearby, verified request needs you. */
class NewBloodRequest extends NabdNotification
{
    public function __construct(public BloodRequest $request, public ?float $distanceKm) {}

    public function isUrgent(): bool
    {
        return true;
    }

    public function pushExpiresAt(): DateTimeInterface
    {
        return $this->request->expires_at;
    }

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
            'type' => BloodType::ltr($this->request->blood_type->value), // title is RTL Arabic: keep "O+" in order
            'hospital' => $this->request->hospital->name,
            'units' => $this->request->unitsRemaining(),
            'urgency' => $this->request->urgency->label(),
        ];
    }
}
