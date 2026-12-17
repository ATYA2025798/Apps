<?php

namespace App\Filament\Resources\Members\Pages;

use App\Enums\Role;
use App\Models\Member;
use App\Models\User;

trait CreatesMemberLogin
{
    /** "حساب التطبيق": create a member login (phone + default password) and link it. */
    protected function createLoginIfAsked(Member $member): void
    {
        if (! ($this->data['create_login'] ?? false) || $member->user_id) {
            return;
        }
        $user = User::query()->firstOrCreate(['phone' => $member->phone], ['name' => $member->name, 'password' => 'password', 'is_active' => true]);
        if (! $user->hasRole(Role::Member->value)) {
            $user->assignRole(Role::Member->value);
        }
        if (! Member::query()->where('user_id', $user->id)->exists()) {
            $member->update(['user_id' => $user->id]);
        }
    }
}
