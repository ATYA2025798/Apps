<?php

namespace App\Notifications;

use App\Models\Group;
use DateTimeInterface;

/** The office moved the group to other days or hours. */
class ScheduleChanged extends StudentPush
{
    public function __construct(public Group $group) {}

    protected function kind(): string
    {
        return 'schedule_changed';
    }

    protected function words(): array
    {
        return ['course' => $this->group->course->title];
    }

    public function pushExpiresAt(): DateTimeInterface
    {
        return now()->addDays(3);
    }

    public function pushTag(object $notifiable): string
    {
        return 'group-'.$this->group->id;
    }
}
