<?php

namespace App\Filament\Resources\Batches\Pages;

use App\Filament\Resources\Batches\CookingBatchResource;
use App\Models\CookingBatch;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateCookingBatch extends CreateRecord
{
    use Concerns;

    protected static string $resource = CookingBatchResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return $this->persist(new CookingBatch(['created_by' => auth()->id()]), $data);
    }

    protected function getRedirectUrl(): string
    {
        return CookingBatchResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
