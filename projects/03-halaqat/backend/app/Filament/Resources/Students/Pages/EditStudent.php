<?php

namespace App\Filament\Resources\Students\Pages;

use App\Actions\Progress\RebuildStudentProgress;
use App\Filament\Resources\Students\StudentResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditStudent extends EditRecord
{
    protected static string $resource = StudentResource::class;

    private ?array $before = null;

    protected function beforeSave(): void
    {
        $this->before = [$this->record->prior_pages, $this->record->plan?->direction];
    }

    /** Prior pages or plan direction changed → rebuild the map. */
    protected function afterSave(): void
    {
        $student = $this->record->fresh('plan');
        if ($this->before !== [$student->prior_pages, $student->plan?->direction]) {
            app(RebuildStudentProgress::class)->handle($student);
        }
    }

    protected function getHeaderActions(): array
    {
        return [ViewAction::make(), DeleteAction::make()];
    }
}
