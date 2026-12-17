<?php

namespace App\Filament\Resources\BoqItems;

use App\Enums\BoqUnit;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\BoqItems\Pages\ManageBoqItems;
use App\Models\BoqItem;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

/** Bill-of-quantities catalogue — unit prices behind every cost estimate. */
class BoqItemResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = BoqItem::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static ?int $navigationSort = 20;

    protected static ?string $recordTitleAttribute = 'code';

    protected static function labelKey(): string
    {
        return 'boq_item';
    }

    protected static function groupKey(): string
    {
        return 'setup';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label(__('admin.fields.code'))->required()->maxLength(20)->unique(ignoreRecord: true)->extraInputAttributes(['dir' => 'ltr']),
            TextInput::make('category')->label(__('admin.fields.category'))->required()->maxLength(30)
                ->datalist(fn () => BoqItem::query()->distinct()->pluck('category')->all()),
            Select::make('unit')->label(__('admin.fields.unit'))->options(BoqUnit::class)->required(),
            TextInput::make('description_ar')->label(__('admin.fields.description_ar'))->required()->maxLength(255)->columnSpan(2),
            TextInput::make('unit_price')->label(__('admin.fields.unit_price'))->numeric()->minValue(0)->required()
                ->prefix(Money::symbol())
                ->formatStateUsing(fn ($state) => $state !== null ? Money::toMajor((int) $state) : null)
                ->dehydrateStateUsing(fn ($state) => Money::toMinor($state)),
            TextInput::make('description_en')->label(__('admin.fields.description_en'))->required()->maxLength(255)->columnSpan(2)->extraInputAttributes(['dir' => 'ltr']),
            Toggle::make('is_active')->label(__('admin.fields.is_active'))->default(true),
        ])->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->columns([
                TextColumn::make('code')->label(__('admin.fields.code'))->searchable()->sortable()->weight('bold'),
                TextColumn::make('category')->label(__('admin.fields.category'))->badge()->color('gray')->sortable(),
                TextColumn::make('description_ar')->label(__('admin.fields.description'))->searchable(['description_ar', 'description_en'])->wrap()
                    ->description(fn (BoqItem $i) => $i->description_en),
                TextColumn::make('unit')->label(__('admin.fields.unit'))->badge()->color('gray'),
                TextColumn::make('unit_price')->label(__('admin.fields.unit_price'))->sortable()->formatStateUsing(fn ($state, BoqItem $i) => Money::format($state, currency: $i->currency)),
                ToggleColumn::make('is_active')->label(__('admin.fields.is_active'))->disabled(fn () => ! auth()->user()->isAdmin()),
            ])
            ->filters([
                SelectFilter::make('category')->label(__('admin.fields.category'))->options(fn () => BoqItem::query()->distinct()->orderBy('category')->pluck('category', 'category')),
                TernaryFilter::make('is_active')->label(__('admin.fields.is_active')),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageBoqItems::route('/')];
    }
}
