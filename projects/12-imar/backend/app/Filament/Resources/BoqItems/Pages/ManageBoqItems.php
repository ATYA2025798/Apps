<?php

namespace App\Filament\Resources\BoqItems\Pages;

use App\Filament\Resources\BoqItems\BoqItemResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageBoqItems extends ManageRecords
{
    protected static string $resource = BoqItemResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->mutateDataUsing(fn (array $data) => $data + ['currency' => config('imar.currency')])];
    }
}
