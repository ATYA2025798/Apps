<?php

namespace App\Notifications;

use App\Models\Donation;

class DonationConfirmed extends NabdNotification
{
    public function __construct(public Donation $donation, public string $nextEligible) {}

    protected function kind(): string
    {
        return 'donation_confirmed';
    }

    protected function requestId(): ?int
    {
        return $this->donation->blood_request_id;
    }

    protected function params(): array
    {
        return ['hospital' => $this->donation->hospital->name, 'date' => $this->nextEligible];
    }
}
