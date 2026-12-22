<?php

namespace App\Filament\Resources\Members\Pages;

use App\Enums\Role;
use App\Filament\Resources\Members\MemberResource;
use App\Filament\Support\LoginActions;
use App\Filament\Support\SubscriptionActions;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditMember extends EditRecord
{
    use CreatesMemberLogin;

    protected static string $resource = MemberResource::class;

    protected function afterSave(): void
    {
        // The member signs in with his number: a new number on the card is his new sign-in number too.
        $user = $this->record->user;
        if ($user && $this->record->wasChanged('phone') && $user->hasExactRoles(Role::Member->value)) {
            User::query()->where('phone', $this->record->phone)->exists()
                ? Notification::make()->warning()->persistent()->title(__('admin.messages.login_phone_taken', ['phone' => $user->phone]))->send()
                : $user->update(['phone' => $this->record->phone]);
        }
        $this->createLoginIfAsked($this->record);
    }

    protected function getHeaderActions(): array
    {
        return [
            SubscriptionActions::subscribe(),
            Action::make('card')->label(__('admin.actions.print_card'))->icon(Heroicon::OutlinedQrCode)
                ->action(fn () => MemberResource::download(collect([$this->record]))),
            MemberResource::reissueQr(),
            LoginActions::newPassword(),
        ];
    }
}
