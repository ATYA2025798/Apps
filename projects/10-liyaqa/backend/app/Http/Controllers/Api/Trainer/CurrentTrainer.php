<?php

namespace App\Http\Controllers\Api\Trainer;

use App\Models\Member;
use App\Models\Trainer;
use Illuminate\Http\Request;

trait CurrentTrainer
{
    protected function trainer(Request $request): Trainer
    {
        $trainer = $request->user()->trainer;
        abort_if(! $trainer || ! $trainer->is_active, 403, __('liyaqa.errors.not_trainer_account'));

        return $trainer;
    }

    /** Spec §8: a trainer sees only his own trainees — anyone else is 404 (no existence leak). */
    protected function ownMember(Request $request, Member $member): Member
    {
        abort_unless($this->trainer($request)->members()->whereKey($member->id)->exists(), 404);

        return $member;
    }
}
