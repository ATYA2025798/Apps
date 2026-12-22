<?php

namespace App\Filament\Resources\Plans;

use App\Enums\Currency;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Plans\Pages\ManagePlans;
use App\Filament\Support\Fmt;
use App\Models\Plan;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PlanResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Plan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    protected static function labelKey(): string
    {
        return 'plan';
    }

    protected static function groupKey(): string
    {
        return 'members';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(80),
            TextInput::make('duration_days')->label(__('admin.fields.duration_days'))->numeric()->integer()->minValue(1)->maxValue(730)->required(),
            Select::make('currency')->label(__('admin.fields.currency'))->options(Currency::class)->default(Currency::ILS->value)->required()->live(),
            TextInput::make('price_minor')->label(__('admin.fields.price'))->numeric()->minValue(0)->required()
                ->formatStateUsing(fn ($state, ?Plan $record) => $state === null ? null : $state / ($record?->currency->minorUnit() ?? 100))
                ->dehydrateStateUsing(fn ($state, Get $get) => Money::parse((string) $state, ($c = $get('currency')) instanceof Currency ? $c : Currency::from($c ?: 'ILS'))),
            TextInput::make('class_limit')->label(__('admin.fields.class_limit'))->helperText(__('admin.fields.class_limit_help'))
                ->numeric()->integer()->minValue(0)->maxValue(500),
            TextInput::make('max_freeze_days')->label(__('admin.fields.max_freeze_days'))->numeric()->integer()->minValue(0)->maxValue(180)->default(0)->required(),
            Toggle::make('is_active')->label(__('admin.fields.is_active'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable()->extraAttributes(['class' => 'ui-name']),
                TextColumn::make('duration_days')->label(__('admin.fields.duration_days'))->sortable(),
                TextColumn::make('price_minor')->label(__('admin.fields.price'))->formatStateUsing(fn (Plan $record) => Fmt::money($record->price_minor, $record->currency)),
                TextColumn::make('class_limit')->label(__('admin.fields.class_limit'))->placeholder(__('admin.fields.unlimited')),
                TextColumn::make('max_freeze_days')->label(__('admin.fields.max_freeze_days')),
                TextColumn::make('subscriptions_count')->counts('subscriptions')->label(__('admin.resources.subscription.many')),
                IconColumn::make('is_active')->label(__('admin.fields.is_active'))->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePlans::route('/')];
    }
}
