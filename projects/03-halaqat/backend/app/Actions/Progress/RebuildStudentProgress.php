<?php

namespace App\Actions\Progress;

use App\Models\PageProgress;
use App\Models\Student;
use Illuminate\Support\Facades\DB;

/**
 * Recomputes page_progress from scratch: prior memorization, then every (non-deleted) recitation in date order.
 * Used after a recitation is deleted or the student's prior pages / direction change.
 */
class RebuildStudentProgress
{
    public function __construct(private SeedPriorMemorization $prior, private ApplyRecitationToProgress $apply) {}

    public function handle(Student $student): void
    {
        DB::transaction(function () use ($student) {
            PageProgress::query()->where('student_id', $student->id)->delete();
            $this->prior->handle($student->load('plan'));
            $student->recitations()->orderBy('recited_on')->orderBy('id')->each(fn ($r) => $this->apply->handle($r));
        });
    }
}
