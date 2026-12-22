<?php

namespace App\Notifications;

use App\Models\Donation;

/** The hospital took back a donation it had confirmed by mistake. */
class DonationVoided extends NabdNotification
{
    public function __construct(public Donation $donation) {}

    protected function kind(): string
    {
        return 'donation_voided';
    }

    protected function requestId(): ?int
    {
        return $this->donation->blood_request_id;
    }

    protected function params(): array
    {
        return ['hospital' => $this->donation->hospital->name];
    }
}
