<?php

namespace App\Filament\Resources\Batches\Pages;

use App\Enums\BatchStatus;
use App\Filament\Resources\Batches\CookingBatchResource;
use App\Models\CookingBatch;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewCookingBatch extends ViewRecord
{
    protected static string $resource = CookingBatchResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CookingBatchResource::advanceAction(),
            CookingBatchResource::consumeAction(),
            EditAction::make()->visible(fn (CookingBatch $record) => $record->status !== BatchStatus::Closed),
        ];
    }
}
