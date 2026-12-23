<?php

namespace App\Notifications;

use App\Models\Delivery;
use App\Push\FcmChannel;
use App\Push\FcmClient;
use App\Push\RingsPhone;
use DateTimeInterface;
use Illuminate\Notifications\Notification;

/**
 * Rings the sponsor's phone when a delivery video was approved; nothing is stored, the sponsorship page is the record.
 * It is about a child and shows on a locked screen: never the orphan's name, photo, place or any other detail.
 */
class VideoReady extends Notification implements RingsPhone
{
    public function __construct(public Delivery $delivery) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return FcmClient::enabled() ? [FcmChannel::class] : [];
    }

    public function isUrgent(): bool
    {
        return false;
    }

    public function pushExpiresAt(): DateTimeInterface
    {
        return now()->addWeek();
    }

    /** One line per sponsorship: next month's video replaces an unread one, both open the same page. */
    public function pushTag(object $notifiable): string
    {
        return 'sponsorship-'.$this->delivery->sponsorship_id;
    }

    /** @return array{kind: string, sponsorship_id: int, title: string, body: string} */
    public function toArray(object $notifiable): array
    {
        $text = fn (string $part) => __('kafala.push.video_ready.'.$part, [], $notifiable->locale ?: null);

        return ['kind' => 'video_ready', 'sponsorship_id' => $this->delivery->sponsorship_id, 'title' => $text('title'), 'body' => $text('body')];
    }
}
