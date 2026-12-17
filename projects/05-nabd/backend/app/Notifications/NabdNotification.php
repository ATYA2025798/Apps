<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * In-app (database) notification read by the donor app via polling.
 * Title/body are rendered in the recipient's locale at send time. FCM can be added as another channel
 * once the owner provides google-services.json.
 */
abstract class NabdNotification extends Notification
{
    abstract protected function kind(): string;

    /** @return array<string, mixed> */
    abstract protected function params(): array;

    abstract protected function requestId(): ?int;

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $locale = $notifiable->locale ?? 'ar';

        return [
            'kind' => $this->kind(),
            'request_id' => $this->requestId(),
            'title' => __('nabd.notify.'.$this->kind().'.title', $this->params(), $locale),
            'body' => __('nabd.notify.'.$this->kind().'.body', $this->params(), $locale),
        ];
    }
}
