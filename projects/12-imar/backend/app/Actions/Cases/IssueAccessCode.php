<?php

namespace App\Actions\Cases;

use App\Exceptions\BusinessRuleException;
use App\Models\CaseFile;
use App\Models\User;

/**
 * Generate a new owner access code. Only the hash is stored; the plain code is shown once to the admin
 * (to print / send to the owner). Issuing a new code signs the owner out of the app.
 */
final class IssueAccessCode
{
    public function handle(CaseFile $case, User $user): string
    {
        if (! $user->isAdmin() && ! ($user->isReviewer() && $user->worksIn((int) $case->unit?->building?->area_id))) {
            throw new BusinessRuleException(__('imar.errors.forbidden'), 'case');
        }
        $digits = (int) config('imar.access_code_digits', 6);
        $code = str_pad((string) random_int(0, 10 ** $digits - 1), $digits, '0', STR_PAD_LEFT);
        $case->update(['owner_access_code' => $code]);
        $case->tokens()->delete();

        return $code;
    }
}
