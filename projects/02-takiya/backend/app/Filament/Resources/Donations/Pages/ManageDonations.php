<?php

namespace App\Filament\Resources\Donations\Pages;

use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\Donations\DonationResource;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Exceptions\Halt;

class ManageDonations extends ManageRecords
{
    protected static string $resource = DonationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->using(function (array $data) {
                try {
                    return DonationResource::record($data);
                } catch (BusinessRuleException $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();
                    throw new Halt;
                }
            }),
        ];
    }
}
