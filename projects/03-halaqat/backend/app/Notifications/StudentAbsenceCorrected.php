<?php

namespace App\Notifications;

/** Follows a wrong absence alert: the child did come (or is excused). */
class StudentAbsenceCorrected extends AttendanceAlert
{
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
