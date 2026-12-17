<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Actions\Attendance\RecordAttendance;
use App\Enums\AttendanceStatus;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class AttendanceController extends Controller
{
    /**
     * Batch attendance (offline outbox). One mark per student per day; re-sending is safe (upsert).
     * Per item: {client_uuid, status: ok|error, id, whatsapp_url, error}. An absence returns a ready wa.me link.
     */
    public function batch(Request $request, RecordAttendance $action): JsonResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.client_uuid' => ['required', 'uuid'],
            'items.*.student_id' => ['required', 'integer'],
            'items.*.date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.today('Asia/Gaza')->addDay()->toDateString()],
            'items.*.status' => ['required', Rule::enum(AttendanceStatus::class)],
        ]);

        $user = $request->user();
        $results = [];
        foreach ($data['items'] as $item) {
            $student = Student::query()->with(['circle', 'parent'])->find($item['student_id']);
            if (! $student || ! $user->can('teach', $student)) {
                $results[] = ['client_uuid' => $item['client_uuid'], 'status' => 'error', 'id' => null, 'whatsapp_url' => null, 'error' => __('halaqat.errors.not_your_student')];

                continue;
            }
            $other = Attendance::query()->where('client_uuid', $item['client_uuid'])
                ->where(fn ($q) => $q->where('student_id', '!=', $student->id)->orWhereDate('date', '!=', $item['date']))->exists();
            if ($other) {
                $results[] = ['client_uuid' => $item['client_uuid'], 'status' => 'error', 'id' => null, 'whatsapp_url' => null, 'error' => __('halaqat.errors.uuid_conflict')];

                continue;
            }
            $r = $action->handle($student, AttendanceStatus::from($item['status']), Carbon::parse($item['date']), $user, $item['client_uuid']);
            $results[] = ['client_uuid' => $item['client_uuid'], 'status' => 'ok', 'id' => $r['attendance']->id, 'whatsapp_url' => $r['whatsapp_url'], 'error' => null];
        }

        return response()->json(['results' => $results]);
    }
}
