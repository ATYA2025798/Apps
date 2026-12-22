<?php

namespace App\Notifications;

use App\Models\BloodRequest;

/** Sent to donors who accepted but had not donated when the request closed (fulfilled / cancelled / expired). */
class RequestNoLongerNeeded extends NabdNotification
{
    public function __construct(public BloodRequest $request) {}

    /** The donor may already be on the way. */
    public function isUrgent(): bool
    {
        return true;
    }

    protected function kind(): string
    {
        return 'closed_'.$this->request->status->value;
    }

    protected function requestId(): ?int
    {
        return $this->request->id;
    }

    protected function params(): array
    {
        return ['hospital' => $this->request->hospital->name];
    }
}
