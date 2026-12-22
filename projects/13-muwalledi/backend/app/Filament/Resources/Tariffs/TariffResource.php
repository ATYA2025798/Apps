<?php

namespace App\Filament\Resources\Tariffs;

use App\Enums\BillingType;
use App\Enums\PeriodType;
use App\Enums\SubscriberCategory;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Tariffs\Pages\ManageTariffs;
use App\Filament\Support\Fmt;
use App\Models\Setting;
use App\Models\Tariff;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** Tariffs with an effective date. kWh prices above the official cap are saved but flagged everywhere. */
class TariffResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Tariff::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCurrencyDollar;

    protected static ?int $navigationSort = 3;

    protected static function labelKey(): string
    {
        return 'tariff';
    }

    protected static function groupKey(): string
    {
        return 'billing';
    }

    public static function form(Schema $schema): Schema
    {
        $cap = fn () => Fmt::money(Setting::int('official_cap_per_kwh'));

        return $schema->components([
            Select::make('billing_type')->label(__('admin.fields.billing_type'))->options(BillingType::class)->required()->live()->default('metered'),
            Select::make('category')->label(__('admin.fields.category'))->options(SubscriberCategory::class)->required()->default('residential'),
            Select::make('period_type')->label(__('admin.fields.period_type'))->options(PeriodType::class)
                ->visible(fn (Get $get) => self::val($get('billing_type')) !== 'metered')
                ->required(fn (Get $get) => self::val($get('billing_type')) !== 'metered')
                ->helperText(__('admin.help.tariff_period')),
            Fmt::moneyInput('price_minor', __('admin.fields.price'))->required()
                ->helperText(fn (Get $get) => match (self::val($get('billing_type'))) {
                    'metered' => __('admin.help.price_kwh', ['cap' => $cap()]),
                    'ampere' => __('admin.help.price_ampere'),
                    default => __('admin.help.price_flat'),
                })
                ->hint(fn (Get $get) => self::val($get('billing_type')) === 'metered' && filled($get('price_minor'))
                    && preg_match('/^\d+(\.\d{1,2})?$/', (string) $get('price_minor')) && Money::parse((string) $get('price_minor')) > Setting::int('official_cap_per_kwh')
                    ? __('admin.cap.above', ['cap' => $cap()]) : null)
                ->hintColor('warning')->live(onBlur: true),
            DatePicker::make('effective_from')->label(__('admin.fields.effective_from'))->required()->default(now(config('muwalledi.display_timezone'))->toDateString()),
            TextInput::make('notes')->label(__('admin.fields.notes'))->maxLength(190),
        ])->columns(2);
    }

    private static function val(mixed $v): ?string
    {
        return $v instanceof BackedEnum ? (string) $v->value : $v;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('effective_from', 'desc')
            ->columns([
                TextColumn::make('billing_type')->label(__('admin.fields.billing_type'))->color('gray'),
                TextColumn::make('category')->label(__('admin.fields.category'))->color('gray'),
                TextColumn::make('period_type')->label(__('admin.fields.period_type'))->placeholder(__('admin.placeholders.per_kwh')),
                TextColumn::make('price_minor')->label(__('admin.fields.price'))->formatStateUsing(fn ($state) => Fmt::money($state))
                    ->badge()->color(fn (Tariff $record) => $record->exceedsCap() ? 'warning' : 'gray')
                    ->description(fn (Tariff $record) => $record->exceedsCap() ? __('admin.cap.above_short') : null),
                TextColumn::make('effective_from')->label(__('admin.fields.effective_from'))->date('Y-m-d')->sortable(),
                TextColumn::make('notes')->label(__('admin.fields.notes'))->placeholder('-')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('billing_type')->label(__('admin.fields.billing_type'))->options(BillingType::class),
                SelectFilter::make('category')->label(__('admin.fields.category'))->options(SubscriberCategory::class),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageTariffs::route('/')];
    }
}
