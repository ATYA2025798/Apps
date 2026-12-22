<?php

namespace App\Filament\Resources\Students\RelationManagers;

use App\Filament\Resources\Recitations\RecitationResource;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;

class RecitationsRelationManager extends RelationManager
{
    protected static string $relationship = 'recitations';

    public static function getTitle($ownerRecord, string $pageClass): string
    {
        return __('admin.sections.recent');
    }

    public function table(Table $table): Table
    {
        $table = RecitationResource::table($table->defaultSort('recited_on', 'desc'))->recordActions([])->toolbarActions([]);
        // The page is already about this student.
        $table->getColumn('student.name')?->hidden();

        return $table;
    }

    public function isReadOnly(): bool
    {
        return true;
    }
}
