<?php

namespace App\Events;

use App\Domain\Queue\QueueSnapshot;
use App\Models\Doctor;
use App\Models\QueueTicket;
use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Broadcast on every queue change (spec §4: channel queue.{doctor}.{date}) and on the clinic's display
 * channel. Public channels carry ticket numbers only — never names or phones.
 * Clients that miss the socket (Reverb down) fall back to polling every 15 s.
 */
class QueueChanged implements ShouldBroadcastNow
{
    use Dispatchable;

    public array $snapshot;

    public ?array $announce = null;

    public function __construct(public Doctor $doctor, public string $date, ?QueueTicket $called = null)
    {
        $this->snapshot = QueueSnapshot::build($doctor, $date)->toPublicArray();
        if ($called) {
            $this->announce = [
                'number' => $called->number,
                'doctor' => $doctor->displayName(),
                'room' => $doctor->room,
                'text' => __('eyadati.announce', ['number' => $called->number, 'doctor' => $doctor->displayName()], 'ar'),
            ];
        }
    }

    /** @return list<Channel> */
    public function broadcastOn(): array
    {
        return [
            new Channel('queue.'.$this->doctor->id.'.'.$this->date),
            new Channel('clinic.'.$this->doctor->clinic_id.'.display'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'queue.changed';
    }

    public function broadcastWith(): array
    {
        return ['snapshot' => $this->snapshot, 'announce' => $this->announce];
    }
}
