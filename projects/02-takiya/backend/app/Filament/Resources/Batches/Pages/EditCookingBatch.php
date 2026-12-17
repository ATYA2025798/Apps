<?php

namespace App\Filament\Resources\Batches\Pages;

use App\Filament\Resources\Batches\CookingBatchResource;
use App\Models\CookingBatch;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditCookingBatch extends EditRecord
{
    use Concerns;

    protected static string $resource = CookingBatchResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var CookingBatch $batch */
        $batch = $this->getRecord();
        $data['total_cost'] = number_format($batch->total_cost_minor / 100, 2, '.', '');
        $data['allocations_input'] = $batch->allocations->map(fn ($a) => ['point_id' => $a->point_id, 'portions' => $a->portions])->all();

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var CookingBatch $record */
        return $this->persist($record, $data);
    }

    protected function getRedirectUrl(): string
    {
        return CookingBatchResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
