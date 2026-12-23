<?php

namespace App\Push;

use App\Models\User;
use App\Support\LocalTime;
use Carbon\CarbonImmutable;
use Illuminate\Notifications\Notification;

/** Queues one message per phone; the sending itself (and its retries) happens in SendPush. */
class FcmChannel
{
    public function send(User $notifiable, Notification&RingsPhone $notification): void
    {
        $content = $notification->toArray($notifiable);
        $data = collect($content)->only(['kind'])->filter(fn ($v) => $v !== null)->map(fn ($v) => (string) $v)->all();
        $urgent = $notification->isUrgent();
        $message = [
            'notification' => ['title' => $content['title'], 'body' => $content['body']],
            'data' => $data,
            'android' => [
                'priority' => $urgent ? 'HIGH' : 'NORMAL',
                'notification' => [
                    'channel_id' => $urgent ? 'urgent' : 'updates',
                    'tag' => $notification->pushTag($notifiable),
                    'visibility' => 'PRIVATE', // a locked phone may hide the text
                ],
            ],
        ];

        $at = $urgent ? null : $this->quietUntil();
        foreach ($notifiable->pushDevices()->pluck('id') as $id) {
            SendPush::dispatch($id, $notifiable->id, $message, $notification->pushExpiresAt()->getTimestamp())->delay($at)->afterCommit();
        }
    }

    /** What can wait does not ring at night (22:00 to 07:00, Gaza): bills issued late, payments synced late. */
    private function quietUntil(): ?CarbonImmutable
    {
        $now = CarbonImmutable::now(LocalTime::tz());

        return match (true) {
            $now->hour >= 22 => $now->addDay()->setTime(7, 0),
            $now->hour < 7 => $now->setTime(7, 0),
            default => null,
        };
    }
}
