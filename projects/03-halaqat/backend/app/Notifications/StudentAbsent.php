<?php

namespace App\Notifications;

use App\Models\Attendance;
use App\Models\Circle;
use Illuminate\Notifications\Notification;

/** In-app notification for the parent (database channel, read by the parent app). */
class StudentAbsent extends Notification
{
    public function __construct(public Attendance $attendance) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $student = $this->attendance->student;

        return [
            'kind' => 'absence',
            'student_id' => $student->id,
            'student_name' => $student->name,
            'date' => $this->attendance->date->toDateString(),
            'circle' => $this->attendance->circle?->name,
            // Uploaded late from an offline phone: "today" would be wrong.
            'title' => $this->attendance->date->isSameDay(today('Asia/Gaza'))
                ? __('halaqat.absence.title', ['name' => $student->name], 'ar')
                : __('halaqat.absence.title_past', ['name' => $student->name, 'date' => $this->attendance->date->toDateString()], 'ar'),
            'body' => __('halaqat.absence.body', ['name' => $student->name, 'date' => $this->attendance->date->toDateString(), 'circle' => Circle::phraseAr($this->attendance->circle)], 'ar'),
        ];
    }
}
