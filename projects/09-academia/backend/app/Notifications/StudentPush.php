<?php

namespace App\Notifications;

use App\Push\FcmChannel;
use App\Push\FcmClient;
use App\Push\RingsPhone;
use Illuminate\Notifications\Notification;

/**
 * Rings a student's phone; nothing is stored, the schedule and payment screens are the record.
 * The text shows on a locked screen, so it never carries a name, an amount or anything about being late.
 */
abstract class StudentPush extends Notification implements RingsPhone
{
    abstract protected function kind(): string;

    /** @return array<string, string> */
    abstract protected function words(): array;

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return FcmClient::enabled() ? [FcmChannel::class] : [];
    }

    public function isUrgent(): bool
    {
        return true;
    }

    /** @return array{kind: string, title: string, body: string} */
    public function toArray(object $notifiable): array
    {
        $text = fn (string $part) => __('academia.push.'.$this->kind().'.'.$part, $this->words(), $notifiable->locale ?: null);

        return ['kind' => $this->kind(), 'title' => $text('title'), 'body' => $text('body')];
    }
}
