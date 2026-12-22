<?php

namespace App\Filament\Support;

use App\Actions\Auth\IssuePassword;
use App\Enums\Role;
use App\Messaging\MessagingChannel;
use App\Models\Member;
use App\Models\Setting;
use App\Models\Trainer;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/** App accounts of members and trainers: the password is random, shown once, and sent by a ready WhatsApp message. */
class LoginActions
{
    /** "كلمة مرور جديدة" on a member or a trainer. */
    public static function newPassword(): Action
    {
        return Action::make('newPassword')->label(__('admin.actions.new_password'))->icon(Heroicon::OutlinedKey)->color('gray')
            ->visible(fn (Member|Trainer $record) => self::allowed($record))
            ->authorize(fn (Member|Trainer $record) => self::allowed($record))
            ->requiresConfirmation()->modalDescription(__('admin.messages.new_password_desc'))
            ->action(fn (Member|Trainer $record) => self::show($record->user, app(IssuePassword::class)->handle($record->user)));
    }

    /** The desk may reset a member; an account that is also staff or a trainer is for the admin only. */
    private static function allowed(Member|Trainer $record): bool
    {
        return $record->user !== null && auth()->user()->can('update', $record)
            && (auth()->user()->isAdmin() || $record->user->hasExactRoles(Role::Member->value));
    }

    public static function show(User $user, string $password): void
    {
        $url = app(MessagingChannel::class)->send($user->phone, __('liyaqa.login_message', [
            'name' => explode(' ', $user->name)[0], 'phone' => $user->phone, 'password' => $password, 'gym' => Setting::get('gym_name'),
        ], 'ar'));
        Notification::make()->success()->persistent()->title(__('admin.messages.login_ready', ['password' => $password]))
            ->body(__('admin.messages.login_ready_desc'))
            ->actions($url ? [Action::make('sendLogin')->button()->label(__('admin.actions.send_whatsapp'))->icon(Heroicon::OutlinedChatBubbleLeftRight)->url($url, shouldOpenInNewTab: true)] : [])
            ->send();
    }
}
