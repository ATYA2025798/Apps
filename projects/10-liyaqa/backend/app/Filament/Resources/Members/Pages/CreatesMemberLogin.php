<?php

namespace App\Filament\Resources\Members\Pages;

use App\Actions\Auth\IssuePassword;
use App\Enums\Role;
use App\Filament\Support\LoginActions;
use App\Models\Member;
use App\Models\User;
use Filament\Notifications\Notification;

trait CreatesMemberLogin
{
    /** "حساب التطبيق": create a member login (phone + a random password of his own) and link it. */
    protected function createLoginIfAsked(Member $member): void
    {
        if (! ($this->data['create_login'] ?? false) || $member->user_id) {
            return;
        }
        $password = IssuePassword::random();
        $user = User::query()->firstOrCreate(['phone' => $member->phone], ['name' => $member->name, 'password' => $password, 'is_active' => true]);
        if (! $user->hasRole(Role::Member->value)) {
            $user->assignRole(Role::Member->value);
        }
        if (! Member::query()->where('user_id', $user->id)->exists()) {
            $member->update(['user_id' => $user->id]);
            // The number already had an account (a trainer who trains here too): its own password stays.
            $user->wasRecentlyCreated
                ? LoginActions::show($user, $password)
                : Notification::make()->info()->persistent()->title(__('admin.messages.login_linked', ['phone' => $user->phone]))->send();
        } else {
            Notification::make()->warning()->persistent()->title(__('admin.messages.login_taken', ['phone' => $member->phone]))->send();
        }
    }
}
