<?php

namespace App\Filament\Resources\Batches\Pages;

use App\Filament\Resources\Batches\CookingBatchResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCookingBatches extends ListRecords
{
    protected static string $resource = CookingBatchResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
