<?php

namespace App\Notifications;

use App\Models\Attendance;
use Illuminate\Notifications\Notification;

/** Follows a wrong absence alert: the child did come (or is excused). */
class StudentAbsenceCorrected extends Notification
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
            'kind' => 'absence_corrected',
            'student_id' => $student->id,
            'student_name' => $student->name,
            'date' => $this->attendance->date->toDateString(),
            'title' => __('halaqat.absence.corrected_title', ['name' => $student->name], 'ar'),
            'body' => __('halaqat.absence.corrected_body', [
                'name' => $student->name, 'date' => $this->attendance->date->toDateString(),
                'status' => __('halaqat.absence.corrected_status.'.$this->attendance->status->value, [], 'ar'),
            ], 'ar'),
        ];
    }
}
