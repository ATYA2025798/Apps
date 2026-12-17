<?php

namespace App\Actions\Cases;

use App\Enums\AssessmentStatus;
use App\Enums\CaseStage;
use App\Exceptions\BusinessRuleException;
use App\Models\CaseEvent;
use App\Models\CaseFile;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Stage machine (spec §3): stages advance strictly one step at a time, each move needs the right role,
 * and every move is written to the immutable case_events timeline.
 *   verified, approved → reviewer of the area (or admin)
 *   funded             → admin or the assigned partner, and only once money is allocated
 *   in_progress, handed_over → the assigned partner
 *   closed             → admin
 */
final class AdvanceCase
{
    public function handle(CaseFile $case, CaseStage $to, User $user, ?string $note = null): CaseFile
    {
        return DB::transaction(function () use ($case, $to, $user, $note) {
            /** @var CaseFile $case */
            $case = CaseFile::query()->lockForUpdate()->findOrFail($case->id);
            $from = $case->stage;

            if ($from->next() !== $to) {
                throw new BusinessRuleException(__('imar.errors.stage_skip', ['from' => $from->label(), 'to' => $to->label()]), 'stage');
            }
            if (! self::mayMove($case, $to, $user)) {
                throw new BusinessRuleException(__('imar.errors.stage_forbidden', ['to' => $to->label()]), 'stage');
            }
            $this->checkPreconditions($case, $to);

            $case->update(['stage' => $to, 'stage_changed_at' => now()]);
            CaseEvent::query()->create([
                'case_id' => $case->id, 'from_stage' => $from, 'to_stage' => $to, 'user_id' => $user->id, 'note' => $note, 'at' => now(),
            ]);

            return $case;
        });
    }

    /** Role check only (also used to show / hide dashboard buttons). */
    public static function mayMove(CaseFile $case, CaseStage $to, User $user): bool
    {
        if (! $user->is_active) {
            return false;
        }
        $assignedPartner = $user->isPartner() && $case->partner_id !== null && $user->partner_id === $case->partner_id;
        $areaReviewer = $user->isReviewer() && $user->worksIn((int) $case->unit?->building?->area_id);

        return match ($to) {
            CaseStage::Verified, CaseStage::Approved => $user->isAdmin() || $areaReviewer,
            CaseStage::Funded => $user->isAdmin() || $assignedPartner,
            CaseStage::InProgress, CaseStage::HandedOver => $assignedPartner,
            CaseStage::Closed => $user->isAdmin(),
            CaseStage::Surveyed => false,
        };
    }

    private function checkPreconditions(CaseFile $case, CaseStage $to): void
    {
        $unit = $case->unit;
        match ($to) {
            CaseStage::Verified => $unit?->latestAssessment?->status === AssessmentStatus::Approved
                ?: throw new BusinessRuleException(__('imar.errors.needs_approved_assessment'), 'stage'),
            CaseStage::Approved => ! $unit?->hasOpenDuplicateFlag()
                ?: throw new BusinessRuleException(__('imar.errors.open_duplicate_flag'), 'stage'),
            CaseStage::Funded => ($case->partner_id !== null && $case->funded_amount > 0)
                ?: throw new BusinessRuleException(__('imar.errors.needs_allocation'), 'stage'),
            default => true,
        };
    }
}
