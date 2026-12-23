<?php

namespace App\Notifications;

use App\Push\FcmChannel;
use App\Push\FcmClient;
use App\Push\RingsPhone;
use Illuminate\Notifications\Notification;

/**
 * Rings a phone; nothing is stored, the app's own screens are the record.
 * The text shows on a locked screen, so it never carries an amount, a debt, an address or a person's name.
 */
abstract class PhonePush extends Notification implements RingsPhone
{
    abstract protected function kind(): string;

    /** @return array<string, string> */
    protected function facts(): array
    {
        return [];
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return FcmClient::enabled() ? [FcmChannel::class] : [];
    }

    public function isUrgent(): bool
    {
        return false;
    }

    /** Which text; the app only needs the kind. */
    protected function text(): string
    {
        return $this->kind();
    }

    /** @return array{kind: string, title: string, body: string} */
    public function toArray(object $notifiable): array
    {
        $text = fn (string $part) => __('muwalledi.push.'.$this->text().'.'.$part, $this->facts(), $notifiable->locale ?: null);

        return ['kind' => $this->kind(), 'title' => $text('title'), 'body' => $text('body')];
    }
}
