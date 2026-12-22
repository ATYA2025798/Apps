<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/** Daily digest to pharmacy staff: batches that just reached 90 or 30 days before expiry. */
class ExpiryWarning extends Notification
{
    /** @param list<array{batch_id:int, medicine:string, batch_no:string, expiry_date:string, quantity:int, days:int}> $batches */
    public function __construct(public int $days, public array $batches) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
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
