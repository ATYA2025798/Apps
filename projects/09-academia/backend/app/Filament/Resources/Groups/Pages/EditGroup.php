<?php

namespace App\Filament\Resources\Groups\Pages;

use App\Actions\Groups\GenerateSessions;
use App\Filament\Resources\Groups\GroupResource;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditGroup extends EditRecord
{
    protected static string $resource = GroupResource::class;

    /** The students' schedule follows the group: new days or hours reach the sessions at once, not after another button. */
    protected function afterSave(): void
    {
        if ($this->record->wasChanged(['days', 'start_date', 'end_date', 'start_time', 'end_time'])) {
            $n = app(GenerateSessions::class)->handle($this->record);
            Notification::make()->success()->title(__('admin.actions.sessions_updated', ['count' => $n]))->send();
        }
        GroupResource::warnClashes($this->record);
    }

    protected function getHeaderActions(): array
    {
        return [
            GroupResource::generateSessionsAction(),
            GroupResource::bulkIssueAction(),
            DeleteAction::make(),
        ];
    }
}
