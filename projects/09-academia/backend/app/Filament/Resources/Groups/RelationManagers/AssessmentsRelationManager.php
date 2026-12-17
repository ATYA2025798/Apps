<?php

namespace App\Filament\Resources\Groups\RelationManagers;

use App\Filament\Pages\Gradebook;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class AssessmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'assessments';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.resources.assessment.many');
    }

    /** Without these the create button read "إضافة assessment" (class name). */
    protected static function getModelLabel(): ?string
    {
        return __('admin.resources.assessment.one');
    }

    protected static function getPluralModelLabel(): ?string
    {
        return __('admin.resources.assessment.many');
    }

    /** Editable on the view page too (trainers cannot open the edit page); policies still guard each action. */
    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->label(__('admin.fields.title'))->required()->maxLength(255),
            TextInput::make('weight')->label(__('admin.fields.weight'))->numeric()->minValue(1)->maxValue(100)->required(),
            TextInput::make('max_score')->label(__('admin.fields.max_score'))->numeric()->minValue(1)->maxValue(1000)->default(100)->required(),
            DatePicker::make('held_on')->label(__('admin.fields.held_on')),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label(__('admin.fields.title')),
                TextColumn::make('weight')->label(__('admin.fields.weight')),
                TextColumn::make('max_score')->label(__('admin.fields.max_score')),
                TextColumn::make('held_on')->label(__('admin.fields.held_on'))->date('Y-m-d')->placeholder('—'),
                TextColumn::make('grades_count')->counts('grades')->label(__('admin.fields.score')),
            ])
            ->headerActions([
                CreateAction::make(),
                Action::make('gradebook')->label(__('admin.gradebook.title'))->icon(Heroicon::OutlinedTableCells)
                    ->url(fn () => Gradebook::getUrl(['group' => $this->getOwnerRecord()->id])),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
