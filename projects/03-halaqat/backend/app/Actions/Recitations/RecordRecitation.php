<?php

namespace App\Actions\Recitations;

use App\Actions\Progress\ApplyRecitationToProgress;
use App\Enums\RecitationType;
use App\Exceptions\BusinessRuleException;
use App\Models\Recitation;
use App\Models\Student;
use App\Models\User;
use App\Support\Quran\QuranIndex;
use App\Support\Quran\ReviewSchedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Records one recitation (from the app or the dashboard), computes the covered pages and runs the review engine.
 * Idempotent by client_uuid: a repeat returns the stored record and $created = false.
 */
class RecordRecitation
{
    public function __construct(private QuranIndex $quran, private ApplyRecitationToProgress $progress) {}

    /**
     * @param  array{client_uuid:string, student_id:int, type:string, from_surah:int, from_ayah:int, to_surah:int, to_ayah:int, grade:int, mistakes?:int|null, note?:string|null, recited_on?:string|null}  $data
     * @return array{recitation: Recitation, created: bool}
     */
    public function handle(array $data, ?User $teacher = null): array
    {
        $existing = Recitation::withTrashed()->where('client_uuid', $data['client_uuid'])->first();
        if ($existing) {
            if ((int) $existing->student_id !== (int) $data['student_id']) {
                throw new BusinessRuleException(__('halaqat.errors.uuid_conflict'), 'client_uuid');
            }

            return ['recitation' => $existing, 'created' => false];
        }

        $grade = (int) $data['grade'];
        if ($grade < ReviewSchedule::MIN_GRADE || $grade > ReviewSchedule::MAX_GRADE) {
            throw new BusinessRuleException(__('halaqat.errors.invalid_grade'), 'grade');
        }
        $range = $this->quran->pagesForRange((int) $data['from_surah'], (int) $data['from_ayah'], (int) $data['to_surah'], (int) $data['to_ayah']);
        $date = isset($data['recited_on']) ? Carbon::parse($data['recited_on']) : today('Asia/Gaza');
        if ($date->gt(today('Asia/Gaza')->addDay())) {
            throw new BusinessRuleException(__('halaqat.errors.future_date'), 'recited_on');
        }
        $student = Student::query()->findOrFail($data['student_id']);

        return DB::transaction(function () use ($data, $teacher, $grade, $range, $date, $student) {
            $recitation = Recitation::query()->create([
                'client_uuid' => $data['client_uuid'],
                'student_id' => $student->id,
                'teacher_id' => $teacher?->id ?? $student->circle?->teacher_id,
                'type' => $data['type'] instanceof RecitationType ? $data['type'] : RecitationType::from($data['type']),
                'from_surah' => $data['from_surah'], 'from_ayah' => $data['from_ayah'],
                'to_surah' => $data['to_surah'], 'to_ayah' => $data['to_ayah'],
                'from_page' => $range['from'], 'to_page' => $range['to'], 'pages_count' => $range['count'],
                'grade' => $grade,
                'mistakes' => (int) ($data['mistakes'] ?? 0),
                'note' => $data['note'] ?? null,
                'recited_on' => $date->toDateString(),
            ]);
            $this->progress->handle($recitation);

            return ['recitation' => $recitation, 'created' => true];
        });
    }
}
