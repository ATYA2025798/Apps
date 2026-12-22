<?php

namespace App\Notifications;

use App\Push\FcmChannel;
use App\Push\FcmClient;
use App\Push\RingsPhone;
use DateTimeInterface;
use Illuminate\Notifications\Notification;

/**
 * In-app (database) notification, which also rings the phone once a Firebase account is set up.
 * Title/body are rendered in the recipient's locale at send time.
 */
abstract class NabdNotification extends Notification implements RingsPhone
{
    abstract protected function kind(): string;

    /** @return array<string, mixed> */
    abstract protected function params(): array;

    abstract protected function requestId(): ?int;

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return FcmClient::enabled() ? ['database', FcmChannel::class] : ['database'];
    }

    public function isUrgent(): bool
    {
        return false;
    }

    public function pushExpiresAt(): DateTimeInterface
    {
        return now()->addDay();
    }

    public function pushTag(object $notifiable): string
    {
        return 'request-'.($this->requestId() ?? $this->kind());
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
