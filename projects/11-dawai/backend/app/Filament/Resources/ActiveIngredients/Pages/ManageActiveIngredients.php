<?php

namespace App\Filament\Resources\ActiveIngredients\Pages;

use App\Filament\Resources\ActiveIngredients\ActiveIngredientResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageActiveIngredients extends ManageRecords
{
    protected static string $resource = ActiveIngredientResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
