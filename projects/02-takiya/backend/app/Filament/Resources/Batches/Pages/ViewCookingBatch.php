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

    public function getTitle(): string
    {
        return $this->getRecord()->dish;
    }

    protected function getHeaderActions(): array
    {
        return [
            CookingBatchResource::advanceAction(),
            CookingBatchResource::consumeAction(),
            EditAction::make()->color('gray')->visible(fn (CookingBatch $record) => $record->status !== BatchStatus::Closed),
        ];
    }
}
