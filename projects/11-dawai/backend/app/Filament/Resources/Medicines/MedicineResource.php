<?php

namespace App\Filament\Resources\Medicines;

use App\Enums\MedicineForm;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Medicines\Pages\ManageMedicines;
use App\Filament\Support\Fmt;
use App\Models\Medicine;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

/** Shared network catalog. Admin edits; pharmacy owners browse. */
class MedicineResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Medicine::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name_ar';

    protected static function labelKey(): string
    {
        return 'medicine';
    }

    protected static function groupKey(): string
    {
        return 'catalog';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name_ar')->label(__('admin.fields.name_ar'))->required()->maxLength(150),
            TextInput::make('name_en')->label(__('admin.fields.name_en'))->required()->maxLength(150)->extraInputAttributes(['dir' => 'ltr']),
            Select::make('active_ingredient_id')->label(__('admin.resources.active_ingredient.one'))->relationship('activeIngredient', 'name')
                ->searchable()->preload()->required()
                ->createOptionForm([TextInput::make('name')->label(__('admin.fields.name_en'))->required(), TextInput::make('name_ar')->label(__('admin.fields.name_ar'))]),
            TextInput::make('strength')->label(__('admin.fields.strength'))->required()->maxLength(40)->placeholder('500 mg')->extraInputAttributes(['dir' => 'ltr']),
            Select::make('form')->label(__('admin.fields.form'))->options(MedicineForm::class)->required(),
            TextInput::make('pack_size')->label(__('admin.fields.pack_size'))->maxLength(40),
            TextInput::make('barcode')->label(__('admin.fields.barcode'))->maxLength(32)->regex('/^\d{6,14}$/')
                ->unique(ignoreRecord: true)->extraInputAttributes(['dir' => 'ltr']),
            Toggle::make('prescription_only')->label(__('admin.fields.prescription_only'))->inline(false),
            Toggle::make('is_chronic')->label(__('admin.fields.is_chronic'))->inline(false),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name_ar')
            ->modifyQueryUsing(fn ($query) => $query->with('activeIngredient'))
            ->columns([
                TextColumn::make('name_ar')->label(__('admin.fields.name_ar'))->searchable()->sortable()->weight('bold'),
                TextColumn::make('name_en')->label(__('admin.fields.name_en'))->searchable()->toggleable(),
                TextColumn::make('activeIngredient.name')->label(__('admin.resources.active_ingredient.one'))->searchable()
                    ->description(fn (Medicine $r) => $r->activeIngredient?->name_ar),
                TextColumn::make('strength')->label(__('admin.fields.strength'))->formatStateUsing(fn (string $state) => Fmt::ltr($state)),
                TextColumn::make('form')->label(__('admin.fields.form'))->badge(),
                TextColumn::make('pack_size')->label(__('admin.fields.pack_size'))->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('barcode')->label(__('admin.fields.barcode'))->searchable()->toggleable(),
                IconColumn::make('prescription_only')->label(__('admin.fields.prescription_only'))->state(fn ($record) => $record->prescription_only ?: null)->icon(Heroicon::Check)->color('gray'),
                IconColumn::make('is_chronic')->label(__('admin.fields.is_chronic'))->state(fn ($record) => $record->is_chronic ?: null)->icon(Heroicon::Check)->color('gray'),
            ])
            ->filters([
                SelectFilter::make('form')->label(__('admin.fields.form'))->options(MedicineForm::class),
                SelectFilter::make('active_ingredient_id')->label(__('admin.resources.active_ingredient.one'))->relationship('activeIngredient', 'name')->searchable()->preload(),
                TernaryFilter::make('is_chronic')->label(__('admin.fields.is_chronic')),
                TernaryFilter::make('prescription_only')->label(__('admin.fields.prescription_only')),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageMedicines::route('/')];
    }
}
