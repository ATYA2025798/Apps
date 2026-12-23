<?php

namespace App\Notifications;

use App\Models\QueueTicket;
use App\Push\FcmChannel;
use App\Push\FcmClient;
use App\Push\RingsPhone;
use DateTimeInterface;
use Illuminate\Notifications\Notification;

/** Spec §6: alert the patient when 3 (or fewer) people are before them. Stored for the app to show, and rings the phone once a Firebase account is set up. */
class TurnApproaching extends Notification implements RingsPhone
{
    public function __construct(public QueueTicket $ticket, public int $ahead, public int $etaMinutes) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return FcmClient::enabled() ? ['database', FcmChannel::class] : ['database'];
    }

    public function isUrgent(): bool
    {
        return true;
    }

    /** Around the time the turn itself comes; the estimate can be 0 or far off, so within 15 to 60 minutes. */
    public function pushExpiresAt(): DateTimeInterface
    {
        return now()->addMinutes(min(60, max(15, $this->etaMinutes)));
    }

    public function pushTag(object $notifiable): string
    {
        return 'ticket-'.$this->ticket->id;
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'turn_approaching',
            'ticket_id' => $this->ticket->id,
            'number' => $this->ticket->number,
            'ahead' => $this->ahead,
            'eta_minutes' => $this->etaMinutes,
            'title' => __('eyadati.approaching.title', ['number' => $this->ticket->number], 'ar'),
            'body' => __('eyadati.approaching.body', ['ahead' => $this->ahead, 'minutes' => $this->etaMinutes], 'ar'),
        ];
    }
}
