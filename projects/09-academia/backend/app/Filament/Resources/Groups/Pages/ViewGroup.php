<?php

namespace App\Filament\Resources\Groups\Pages;

use App\Filament\Resources\Groups\GroupResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

/** Trainers work from this page (sessions, QR, assessments); office staff can also edit. */
class ViewGroup extends ViewRecord
{
    protected static string $resource = GroupResource::class;

    protected function getHeaderActions(): array
    {
        return [GroupResource::bulkIssueAction(), EditAction::make()];
    }
}
