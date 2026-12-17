<?php

namespace App\Filament\Resources\Members\Pages;

use App\Filament\Resources\Members\MemberResource;
use App\Filament\Support\SubscriptionActions;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditMember extends EditRecord
{
    use CreatesMemberLogin;

    protected static string $resource = MemberResource::class;

    protected function afterSave(): void
    {
        $this->createLoginIfAsked($this->record);
    }

    protected function getHeaderActions(): array
    {
        return [
            SubscriptionActions::subscribe(),
            Action::make('card')->label(__('admin.actions.print_card'))->icon(Heroicon::OutlinedQrCode)
                ->action(fn () => MemberResource::download(collect([$this->record]))),
            MemberResource::reissueQr(),
        ];
    }
}
