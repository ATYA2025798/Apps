<?php

namespace App\Actions\Assessments;

use App\Actions\Cases\AdvanceCase;
use App\Enums\AssessmentStatus;
use App\Enums\CaseStage;
use App\Exceptions\BusinessRuleException;
use App\Models\Assessment;
use App\Models\AssessmentVersion;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Reviewer decisions on a submitted assessment (spec §3):
 *  • approve — blocked while the unit has an open duplicate flag; moves the case surveyed → verified.
 *  • return  — back to the engineer with a note; the current data is frozen as a version and `version` increases.
 *  • reject  — the assessment is not valid (e.g. not a home); the unit can be surveyed again.
 */
final class ReviewAssessment
{
    public function __construct(private AdvanceCase $advance) {}

    public function approve(Assessment $assessment, User $reviewer, ?string $note = null): Assessment
    {
        $this->guard($assessment, $reviewer);
        if ($assessment->unit->hasOpenDuplicateFlag()) {
            throw new BusinessRuleException(__('imar.errors.open_duplicate_flag'), 'status');
        }

        return DB::transaction(function () use ($assessment, $reviewer, $note) {
            $assessment->update([
                'status' => AssessmentStatus::Approved, 'review_note' => $note, 'reviewed_by' => $reviewer->id, 'reviewed_at' => now(),
            ]);
            $case = $assessment->unit->case;
            if ($case && $case->stage === CaseStage::Surveyed) {
                $this->advance->handle($case, CaseStage::Verified, $reviewer, $note);
            }

            return $assessment->refresh();
        });
    }

    public function return(Assessment $assessment, User $reviewer, string $note): Assessment
    {
        $this->guard($assessment, $reviewer);
        if (trim($note) === '') {
            throw new BusinessRuleException(__('imar.errors.note_required'), 'review_note');
        }

        return DB::transaction(function () use ($assessment, $reviewer, $note) {
            AssessmentVersion::query()->create([
                'assessment_id' => $assessment->id, 'version' => $assessment->version, 'snapshot' => $assessment->snapshot(),
                'review_note' => $note, 'returned_by' => $reviewer->id,
            ]);
            $assessment->update([
                'status' => AssessmentStatus::Returned, 'review_note' => $note, 'reviewed_by' => $reviewer->id, 'reviewed_at' => now(),
                'version' => $assessment->version + 1,
            ]);

            return $assessment->refresh();
        });
    }

    public function reject(Assessment $assessment, User $reviewer, string $note): Assessment
    {
        $this->guard($assessment, $reviewer, $assessment->status->isRejectable());
        if (trim($note) === '') {
            throw new BusinessRuleException(__('imar.errors.note_required'), 'review_note');
        }
        $assessment->update([
            'status' => AssessmentStatus::Rejected, 'review_note' => $note, 'reviewed_by' => $reviewer->id, 'reviewed_at' => now(),
        ]);

        return $assessment->refresh();
    }

    private function guard(Assessment $assessment, User $reviewer, ?bool $open = null): void
    {
        if (! $reviewer->can('review', $assessment)) {
            throw new BusinessRuleException(__('imar.errors.forbidden'), 'status');
        }
        if (! ($open ?? $assessment->status->isReviewable())) {
            throw new BusinessRuleException(__('imar.errors.not_reviewable'), 'status');
        }
    }
}
