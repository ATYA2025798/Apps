<?php

namespace App\Filament\Resources\Orphans\RelationManagers;

use App\Enums\UpdateType;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class UpdatesRelationManager extends RelationManager
{
    protected static string $relationship = 'updates';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.resources.update.many');
    }

    /** Editable from the orphan's view page too (user guide: "من صفحة اليتيم ← الوثائق/التحديثات"). */
    public function isReadOnly(): bool
    {
        return false;
    }

    protected static function getModelLabel(): ?string
    {
        return __('admin.resources.update.one');
    }

    protected static function getPluralModelLabel(): ?string
    {
        return __('admin.resources.update.many');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('type')->label(__('admin.fields.type'))->options(UpdateType::class)->required(),
            Toggle::make('visible_to_sponsor')->label(__('admin.fields.visible_to_sponsor'))->default(true),
            Textarea::make('body')->label(__('admin.fields.body'))->required()->columnSpanFull()->rows(4),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label(__('admin.fields.date'))->date(),
                TextColumn::make('type')->label(__('admin.fields.type'))->badge(),
                TextColumn::make('body')->label(__('admin.fields.body'))->limit(80)->wrap(),
                TextColumn::make('author.name')->label(__('admin.fields.agent'))->placeholder('-'),
                IconColumn::make('visible_to_sponsor')->label(__('admin.fields.visible_to_sponsor'))->boolean(),
            ])
            ->headerActions([
                CreateAction::make()->mutateDataUsing(fn (array $data) => $data + ['author_id' => auth()->id()]),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
