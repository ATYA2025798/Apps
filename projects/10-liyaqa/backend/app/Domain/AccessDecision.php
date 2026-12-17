<?php

namespace App\Domain;

use App\Enums\DenyReason;

final class AccessDecision
{
    public function __construct(
        public readonly bool $allowed,
        public readonly ?DenyReason $reason = null,
        public readonly ?int $subscriptionId = null,
        public readonly ?string $endDate = null,
        public readonly ?int $daysLeft = null,
    ) {}

    public static function deny(DenyReason $reason, ?int $subscriptionId = null, ?string $endDate = null): self
    {
        return new self(false, $reason, $subscriptionId, $endDate);
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'result' => $this->allowed ? 'allowed' : 'denied',
            'reason' => $this->reason?->value,
            'reason_label' => $this->reason?->label(),
            'subscription_id' => $this->subscriptionId,
            'end_date' => $this->endDate,
            'days_left' => $this->daysLeft,
        ];
    }
}
