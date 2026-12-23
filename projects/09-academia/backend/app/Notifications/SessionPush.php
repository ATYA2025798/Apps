<?php

namespace App\Notifications;

use App\Models\GroupSession;
use DateTimeInterface;

/** One session: it starts soon, it was cancelled, or it is on again after being cancelled. */
class SessionPush extends StudentPush
{
    public const SOON = 'session_soon';

    public const CANCELLED = 'session_cancelled';

    public const RESTORED = 'session_restored';

    public function __construct(public GroupSession $session, private string $kind) {}

    protected function kind(): string
    {
        return $this->kind;
    }

    protected function words(): array
    {
        return [
            'course' => $this->session->group->course->title,
            'date' => $this->session->date->format('Y/m/d'),
            'time' => substr((string) $this->session->start_time, 0, 5),
        ];
    }

    public function pushExpiresAt(): DateTimeInterface
    {
        return $this->session->startsAt();
    }

    /** One line per session: "cancelled" replaces "starts soon". */
    public function pushTag(object $notifiable): string
    {
        return 'session-'.$this->session->id;
    }
}
