<?php

namespace App\Filament\Resources\ExchangeRates;

use App\Enums\Currency;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\ExchangeRates\Pages\ManageExchangeRates;
use App\Models\ExchangeRate;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

class ExchangeRateResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = ExchangeRate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static ?int $navigationSort = 2;

    protected static function labelKey(): string
    {
        return 'exchange_rate';
    }

    protected static function groupKey(): string
    {
        return 'settings';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('from_currency')->label(__('admin.fields.from_currency'))
                ->options([Currency::USD->value => Currency::USD->label(), Currency::JOD->value => Currency::JOD->label()])->required(),
            Select::make('to_currency')->label(__('admin.fields.to_currency'))
                ->options([Currency::ILS->value => Currency::ILS->label()])->default(Currency::ILS->value)->required(),
            TextInput::make('rate')->label(__('admin.fields.rate'))->numeric()->minValue(0.000001)->required()
                ->helperText('1 USD = ? ILS'),
            DatePicker::make('date')->label(__('admin.fields.date'))->default(now())->required()
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, callable $get) => $rule
                    ->where('from_currency', $get('from_currency'))->where('to_currency', $get('to_currency'))),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->emptyStateHeading(static::getEmptyStateHeading())->emptyStateDescription(null)
            ->defaultSort('date', 'desc')
            ->columns([
                TextColumn::make('date')->label(__('admin.fields.date'))->date()->sortable(),
                TextColumn::make('from_currency')->label(__('admin.fields.from_currency'))->badge(),
                TextColumn::make('to_currency')->label(__('admin.fields.to_currency'))->badge(),
                TextColumn::make('rate')->label(__('admin.fields.rate')),
            ])
            ->filters([
                SelectFilter::make('from_currency')->label(__('admin.fields.from_currency'))
                    ->options([Currency::USD->value => 'USD', Currency::JOD->value => 'JOD']),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageExchangeRates::route('/')];
    }
}
