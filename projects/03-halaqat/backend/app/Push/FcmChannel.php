<?php

namespace App\Push;

use App\Models\User;
use Illuminate\Notifications\Notification;

/** Queues one message per phone; the sending itself (and its retries) happens in SendPush. */
class FcmChannel
{
    public function send(User $notifiable, Notification&RingsPhone $notification): void
    {
        $content = $notification->toArray($notifiable);
        $data = collect($content)->only(['kind', 'request_id', 'student_id'])->filter(fn ($v) => $v !== null)->map(fn ($v) => (string) $v)->all();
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

        foreach ($notifiable->pushDevices()->pluck('id') as $id) {
            SendPush::dispatch($id, $notifiable->id, $message, $notification->pushExpiresAt()->getTimestamp())->afterCommit();
        }
    }
}
