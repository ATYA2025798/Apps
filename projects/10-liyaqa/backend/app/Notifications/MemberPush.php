<?php

namespace App\Notifications;

use App\Push\FcmChannel;
use App\Push\FcmClient;
use App\Push\RingsPhone;
use Illuminate\Notifications\Notification;

/**
 * Rings a member's phone; nothing is stored, the card and the bookings list are the record.
 * The text shows on a locked screen, so it never carries health notes, measurements or money.
 */
abstract class MemberPush extends Notification implements RingsPhone
{
    abstract protected function kind(): string;

    /** @return array<string, string|null> words of the sentence */
    abstract protected function words(): array;

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return FcmClient::enabled() ? [FcmChannel::class] : [];
    }

    /** @return array{kind: string, title: string, body: string} */
    public function toArray(object $notifiable): array
    {
        $text = fn (string $part) => __('liyaqa.push.'.$this->kind().'.'.$part, $this->words(), $notifiable->locale ?: null);

        return ['kind' => $this->kind(), 'title' => $text('title'), 'body' => $text('body')];
    }
}
