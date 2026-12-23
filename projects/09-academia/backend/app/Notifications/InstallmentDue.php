<?php

namespace App\Notifications;

use App\Models\Installment;
use DateTimeInterface;

class InstallmentDue extends StudentPush
{
    public function __construct(public Installment $installment, private DateTimeInterface $expiresAt) {}

    protected function kind(): string
    {
        return 'installment_due';
    }

    protected function words(): array
    {
        return ['course' => $this->installment->enrollment->group->course->title, 'date' => $this->installment->due_date->format('Y/m/d')];
    }

    public function isUrgent(): bool
    {
        return false;
    }

    public function pushExpiresAt(): DateTimeInterface
    {
        return $this->expiresAt;
    }

    public function pushTag(object $notifiable): string
    {
        return 'installment-'.$this->installment->id;
    }
}
