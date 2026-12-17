<?php

namespace App\Filament\Resources\Reports\Pages;

use App\Filament\Resources\Reports\PublicReportResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageReports extends ManageRecords
{
    protected static string $resource = PublicReportResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->mutateDataUsing(fn (array $data) => $data + ['created_by' => auth()->id()])];
    }
}
