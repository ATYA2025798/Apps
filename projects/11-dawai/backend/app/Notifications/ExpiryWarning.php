<?php

namespace App\Notifications;

use App\Push\FcmChannel;
use App\Push\FcmClient;
use App\Push\RingsPhone;
use App\Support\Clock;
use DateTimeInterface;
use Illuminate\Notifications\Notification;

/** Daily digest to pharmacy staff: batches that just reached 90 or 30 days before expiry. */
class ExpiryWarning extends Notification implements RingsPhone
{
    /** @param list<array{batch_id:int, medicine:string, batch_no:string, expiry_date:string, quantity:int, days:int}> $batches */
    public function __construct(public int $days, public array $batches) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return FcmClient::enabled() ? ['database', FcmChannel::class] : ['database'];
    }

    public function pushText(object $notifiable): array
    {
        return [
            'title' => __('dawai.notifications.expiry_push_title', [], $notifiable->locale ?? 'ar'),
            'body' => __('dawai.notifications.expiry_push_body', [], $notifiable->locale ?? 'ar'),
        ];
    }

    public function isUrgent(): bool
    {
        return false;
    }

    public function pushExpiresAt(): DateTimeInterface
    {
        return now()->addDay();
    }

    /** The 90-day and 30-day warnings of one day show as one line on the phone. */
    public function pushTag(object $notifiable): string
    {
        return 'expiry-'.Clock::today()->toDateString();
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'expiry_warning',
            'days' => $this->days,
            'batches' => $this->batches,
            'title' => __('dawai.notifications.expiry_title', ['days' => $this->days], $notifiable->locale ?? 'ar'),
            'body' => __('dawai.notifications.expiry_body', ['count' => count($this->batches), 'days' => $this->days], $notifiable->locale ?? 'ar'),
        ];
    }
}
