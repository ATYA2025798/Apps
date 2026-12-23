<?php

namespace App\Push;

use App\Models\User;
use Illuminate\Notifications\Notification;

/** Queues one message per phone; the sending itself (and its retries) happens in SendPush. */
class FcmChannel
{
    public function send(User $notifiable, Notification&RingsPhone $notification): void
    {
        $urgent = $notification->isUrgent();
        $message = [
            'notification' => $notification->pushText($notifiable),
            'data' => ['kind' => $notification->toArray($notifiable)['kind']], // no ids: which medicine is nobody else's business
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
