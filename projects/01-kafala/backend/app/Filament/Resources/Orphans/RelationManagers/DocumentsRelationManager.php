<?php

namespace App\Filament\Resources\Orphans\RelationManagers;

use App\Enums\DocumentType;
use App\Models\OrphanDocument;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class DocumentsRelationManager extends RelationManager
{
    protected static string $relationship = 'documents';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.resources.document.many');
    }

    /** Editable from the orphan's view page too (user guide: "من صفحة اليتيم ← الوثائق/التحديثات"). */
    public function isReadOnly(): bool
    {
        return false;
    }

    protected static function getModelLabel(): ?string
    {
        return __('admin.resources.document.one');
    }

    protected static function getPluralModelLabel(): ?string
    {
        return __('admin.resources.document.many');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('type')->label(__('admin.fields.type'))->options(DocumentType::class)->required(),
            FileUpload::make('file_path')->label(__('admin.fields.file'))->disk('local')->directory('orphan-documents')
                ->visibility('private')->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])->maxSize(8192)
                ->storeFileNamesIn('original_name')->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('type')->label(__('admin.fields.type'))->badge(),
                TextColumn::make('original_name')->label(__('admin.fields.file')),
                TextColumn::make('created_at')->label(__('admin.fields.created_at'))->date(),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([
                Action::make('download')->label(__('admin.actions.download'))->icon(Heroicon::OutlinedArrowDownTray)
                    ->url(fn (OrphanDocument $record) => route('admin.media.document', $record))->openUrlInNewTab(),
                DeleteAction::make(),
            ]);
    }
}
