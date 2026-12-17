<?php

namespace App\Filament\Resources\ExchangeRates;

use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopedToShop;
use App\Filament\Resources\ExchangeRates\Pages\ManageExchangeRates;
use App\Models\ExchangeRate;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

/** The owner enters the USD→ILS rate each day; the till uses the latest one (sales keep their own snapshot). */
class ExchangeRateResource extends Resource
{
    use LocalizedResource, ScopedToShop;

    protected static ?string $model = ExchangeRate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCurrencyDollar;

    protected static ?int $navigationSort = 3;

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
            DatePicker::make('date')->label(__('admin.fields.date'))->default(now('Asia/Gaza')->toDateString())->required()
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get) => $rule->where('shop_id', auth()->user()->shop_id)->where('currency', 'USD')),
            Hidden::make('currency')->default('USD'),
            TextInput::make('rate')->label(__('admin.fields.usd_rate'))->required()->regex('/^\d+(\.\d{1,6})?$/')
                ->helperText(__('admin.fields.usd_rate_help'))->extraInputAttributes(['dir' => 'ltr']),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('date', 'desc')
            ->columns([
                TextColumn::make('date')->label(__('admin.fields.date'))->date('Y-m-d')->sortable(),
                TextColumn::make('currency')->label(__('admin.fields.currency')),
                TextColumn::make('rate')->label(__('admin.fields.usd_rate'))->formatStateUsing(fn ($state) => '1 $ = '.rtrim(rtrim((string) $state, '0'), '.').' ₪'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageExchangeRates::route('/')];
    }
}
