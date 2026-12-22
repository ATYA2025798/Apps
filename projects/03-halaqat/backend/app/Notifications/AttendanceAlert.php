<?php

namespace App\Notifications;

use App\Models\Attendance;
use App\Push\FcmChannel;
use App\Push\FcmClient;
use App\Push\RingsPhone;
use DateTimeInterface;
use Illuminate\Notifications\Notification;

/** For the parent: kept in the app, and rings the phone once a Firebase account is set up. */
abstract class AttendanceAlert extends Notification implements RingsPhone
{
    public function __construct(public Attendance $attendance) {}

    /** @return array<string, mixed> */
    abstract public function toArray(object $notifiable): array;

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return FcmClient::enabled() ? ['database', FcmChannel::class] : ['database'];
    }

    public function isUrgent(): bool
    {
        return true;
    }

    public function pushExpiresAt(): DateTimeInterface
    {
        return now()->addDay();
    }

    /** One line per child and day, so a correction takes the place of the wrong alert. */
    public function pushTag(object $notifiable): string
    {
        return 'attendance-'.$this->attendance->student_id.'-'.$this->attendance->date->toDateString();
    }
}
