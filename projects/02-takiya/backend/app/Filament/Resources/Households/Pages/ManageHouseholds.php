<?php

namespace App\Filament\Resources\Households\Pages;

use App\Filament\Resources\Households\HouseholdResource;
use App\Models\DistributionPoint;
use App\Models\Household;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageHouseholds extends ManageRecords
{
    protected static string $resource = HouseholdResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('printPoint')->label(__('admin.actions.print_point_cards'))->icon(Heroicon::OutlinedPrinter)->color('gray')
                ->schema([
                    Select::make('point_id')->label(__('admin.fields.default_point'))->required()
                        ->options(fn () => DistributionPoint::query()->orderBy('name')->pluck('name', 'id')),
                ])
                ->action(fn (array $data) => HouseholdResource::download(
                    Household::query()->active()->where('default_point_id', $data['point_id'])->get()
                )),
            CreateAction::make(),
        ];
    }
}
