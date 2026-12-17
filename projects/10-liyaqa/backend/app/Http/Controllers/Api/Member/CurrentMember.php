<?php

namespace App\Http\Controllers\Api\Member;

use App\Models\Member;
use Illuminate\Http\Request;

trait CurrentMember
{
    /** The member record linked to the logged-in account; 403 when the account has none. */
    protected function member(Request $request): Member
    {
        $member = $request->user()->member;
        abort_if(! $member || ! $member->is_active, 403, __('liyaqa.errors.not_member_account'));

        return $member;
    }
}
