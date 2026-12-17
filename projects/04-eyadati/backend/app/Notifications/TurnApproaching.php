<?php

namespace App\Notifications;

use App\Models\QueueTicket;
use Illuminate\Notifications\Notification;

/** Spec §6: alert the patient when 3 (or fewer) people are before them. Stored for the app to show. */
class TurnApproaching extends Notification
{
    public function __construct(public QueueTicket $ticket, public int $ahead, public int $etaMinutes) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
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
