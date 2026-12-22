<?php

namespace App\Actions\Attendance;

use App\Enums\AttendanceStatus;
use App\Messaging\MessagingChannel;
use App\Models\Attendance;
use App\Models\Circle;
use App\Models\Student;
use App\Models\User;
use App\Notifications\StudentAbsenceCorrected;
use App\Notifications\StudentAbsent;
use Illuminate\Support\Carbon;

/**
 * One attendance mark per student per day (upsert — the last mark of the day wins).
 * Marking "absent" notifies the parent in-app once per day (and once more if it is corrected) and returns a ready wa.me link for the teacher.
 */
class RecordAttendance
{
    public function __construct(private MessagingChannel $messaging) {}

    /** @return array{attendance: Attendance, whatsapp_url: string|null, notified: bool} */
    public function handle(Student $student, AttendanceStatus $status, Carbon $date, ?User $by = null, ?string $clientUuid = null): array
    {
        $attendance = Attendance::query()->firstOrNew(['student_id' => $student->id, 'date' => $date->format('Y-m-d')]);
        $wasAbsent = $attendance->exists && $attendance->status === AttendanceStatus::Absent;
        $attendance->fill([
            'status' => $status,
            'circle_id' => $student->circle_id,
            'recorded_by' => $by?->id,
            'client_uuid' => $attendance->client_uuid ?? $clientUuid,
        ])->save();

        // The parent was told "absent" and it is not true any more: a worried family must hear it from us too.
        if ($wasAbsent && $status !== AttendanceStatus::Absent && $attendance->parent_notified_at !== null) {
            $student->parent?->notify(new StudentAbsenceCorrected($attendance->setRelation('student', $student)));
            $attendance->forceFill(['parent_notified_at' => null])->save();
        }

        $notified = false;
        $url = null;
        if ($status === AttendanceStatus::Absent && $student->parent) {
            if ($attendance->parent_notified_at === null) {
                $student->parent->notify(new StudentAbsent($attendance->setRelation('student', $student)));
                $attendance->forceFill(['parent_notified_at' => now()])->save();
                $notified = true;
            }
            $url = $this->messaging->send($student->parent->phone, __('halaqat.absence.whatsapp', [
                'name' => $student->name, 'date' => $date->toDateString(), 'circle' => Circle::phraseAr($student->circle),
            ], 'ar'));
        }

        return ['attendance' => $attendance, 'whatsapp_url' => $url, 'notified' => $notified];
    }
}
