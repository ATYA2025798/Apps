<?php

namespace App\Actions\Cases;

use App\Enums\CaseStage;
use App\Exceptions\BusinessRuleException;
use App\Models\CaseFile;
use App\Models\Partner;
use App\Models\User;

/** Admin assigns the implementing / funding partner of an approved case before money is allocated. */
final class AssignPartner
{
    public function handle(CaseFile $case, ?Partner $partner, User $user): CaseFile
    {
        if (! $user->isAdmin()) {
            throw new BusinessRuleException(__('imar.errors.forbidden'), 'partner_id');
        }
        if ($case->stage !== CaseStage::Approved || $case->funded_amount > 0) {
            throw new BusinessRuleException(__('imar.errors.assign_partner_stage'), 'partner_id');
        }
        $case->update(['partner_id' => $partner?->id]);

        return $case;
    }
}
