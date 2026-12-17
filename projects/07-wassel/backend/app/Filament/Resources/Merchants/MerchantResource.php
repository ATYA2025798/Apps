<?php

namespace App\Filament\Resources\Merchants;

use App\Enums\FeePayer;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Merchants\Pages\ManageMerchants;
use App\Models\Merchant;
use App\Models\Zone;
use App\Support\Money;
use App\Support\Phone;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MerchantResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Merchant::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static ?int $navigationSort = 31;

    protected static ?string $recordTitleAttribute = 'name';

    protected static function labelKey(): string
    {
        return 'merchant';
    }

    protected static function groupKey(): string
    {
        return 'setup';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(120),
            TextInput::make('phone')->label(__('admin.fields.phone'))->tel()->required()->regex(Phone::ANY_REGEX)->extraInputAttributes(['dir' => 'ltr']),
            TextInput::make('pickup_address')->label(__('admin.fields.pickup_address'))->required()->maxLength(255)->columnSpanFull(),
            Select::make('zone_id')->label(__('admin.fields.zone'))->options(fn () => Zone::query()->orderBy('name')->pluck('name', 'id')),
            Select::make('default_fee_payer')->label(__('admin.fields.default_fee_payer'))->options(FeePayer::class)->required()->default(FeePayer::Customer->value),
            TextInput::make('fee_override')->label(__('admin.fields.fee_override'))->numeric()->minValue(0)->maxValue(100000)->suffix('₪')
                ->helperText(__('admin.help.fee_override'))
                ->formatStateUsing(fn ($state) => Money::toMajor($state))->dehydrateStateUsing(fn ($state) => filled($state) ? Money::toMinor($state) : null),
            Toggle::make('is_active')->label(__('admin.fields.is_active'))->default(true),
            Textarea::make('notes')->label(__('admin.fields.notes'))->rows(2)->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable()->sortable()->description(fn (Merchant $m) => $m->pickup_address),
                TextColumn::make('phone')->label(__('admin.fields.phone'))->searchable(),
                TextColumn::make('default_fee_payer')->label(__('admin.fields.default_fee_payer'))->badge(),
                TextColumn::make('fee_override')->label(__('admin.fields.fee_override'))->formatStateUsing(fn ($state) => Money::format($state))->placeholder(__('admin.fields.zone_fee')),
                TextColumn::make('orders_count')->label(__('admin.fields.orders_count'))->counts('orders')->sortable(),
                IconColumn::make('is_active')->label(__('admin.fields.is_active'))->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageMerchants::route('/')];
    }
}
