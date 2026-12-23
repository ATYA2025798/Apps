<?php

namespace App\Notifications;

use App\Models\Payment;
use App\Support\LocalTime;
use DateTimeInterface;

/** The subscriber's payment reached his account. */
class PaymentRecorded extends PhonePush
{
    public function __construct(public Payment $payment) {}

    protected function kind(): string
    {
        return 'payment_recorded';
    }

    /** With its day: a payment the collector's phone sent days later must not look like another one. */
    protected function facts(): array
    {
        return ['receipt' => $this->payment->receipt_no, 'day' => LocalTime::localDate($this->payment->paid_at)];
    }

    /** Counted from the payment itself: a very late one stays silent. */
    public function pushExpiresAt(): DateTimeInterface
    {
        return $this->payment->paid_at->copy()->addDays(7);
    }

    /** One line per payment: "cancelled" replaces "recorded". */
    public function pushTag(object $notifiable): string
    {
        return 'payment-'.$this->payment->id;
    }
}
