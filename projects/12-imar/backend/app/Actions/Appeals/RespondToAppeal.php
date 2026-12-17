<?php

namespace App\Actions\Appeals;

use App\Enums\AppealStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Appeal;
use App\Models\User;

/** A reviewer of the area (or an admin) accepts or rejects an open appeal with a written response. */
final class RespondToAppeal
{
    public function handle(Appeal $appeal, AppealStatus $decision, string $response, User $user): Appeal
    {
        if ($appeal->status !== AppealStatus::Open) {
            throw new BusinessRuleException(__('imar.errors.appeal_not_open'), 'status');
        }
        if ($decision === AppealStatus::Open) {
            throw new BusinessRuleException(__('imar.errors.appeal_decision'), 'status');
        }
        if (! $user->can('respond', $appeal)) {
            throw new BusinessRuleException(__('imar.errors.forbidden'), 'status');
        }
        if (trim($response) === '') {
            throw new BusinessRuleException(__('imar.errors.note_required'), 'response');
        }
        $appeal->update(['status' => $decision, 'response' => $response, 'responded_by' => $user->id, 'responded_at' => now()]);

        return $appeal->refresh();
    }
}
