<?php

namespace App\Filament\Resources\ActiveIngredients;

use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\ActiveIngredients\Pages\ManageActiveIngredients;
use App\Models\ActiveIngredient;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ActiveIngredientResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = ActiveIngredient::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    protected static function labelKey(): string
    {
        return 'active_ingredient';
    }

    protected static function groupKey(): string
    {
        return 'catalog';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('admin.fields.name_en'))->required()->maxLength(150)->unique(ignoreRecord: true)->extraInputAttributes(['dir' => 'ltr']),
            TextInput::make('name_ar')->label(__('admin.fields.name_ar'))->maxLength(150),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->modifyQueryUsing(fn ($query) => $query->withCount('medicines'))
            ->columns([
                TextColumn::make('name_ar')->label(__('admin.fields.name_ar'))->searchable()->sortable(),
                TextColumn::make('name')->label(__('admin.fields.name_en'))->searchable()->sortable(),
                TextColumn::make('medicines_count')->label(__('admin.fields.medicines_count'))->sortable(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()->disabled(fn (ActiveIngredient $r) => $r->medicines_count > 0)]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageActiveIngredients::route('/')];
    }
}
