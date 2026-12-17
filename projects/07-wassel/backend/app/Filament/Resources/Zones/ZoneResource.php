<?php

namespace App\Filament\Resources\Zones;

use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Zones\Pages\ManageZones;
use App\Models\Zone;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ZoneResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Zone::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static ?int $navigationSort = 30;

    protected static function labelKey(): string
    {
        return 'zone';
    }

    protected static function groupKey(): string
    {
        return 'setup';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(80)->unique(ignoreRecord: true),
            TextInput::make('delivery_fee')->label(__('admin.fields.delivery_fee'))->numeric()->required()->minValue(0)->maxValue(100000)->suffix('₪')
                ->formatStateUsing(fn ($state) => Money::toMajor($state))->dehydrateStateUsing(fn ($state) => Money::toMinor($state)),
            TextInput::make('center_lat')->label(__('admin.fields.center_lat'))->numeric()->minValue(-90)->maxValue(90)->extraInputAttributes(['dir' => 'ltr']),
            TextInput::make('center_lng')->label(__('admin.fields.center_lng'))->numeric()->minValue(-180)->maxValue(180)->extraInputAttributes(['dir' => 'ltr']),
            Textarea::make('polygon')->label(__('admin.fields.polygon'))->helperText(__('admin.help.polygon'))->rows(3)->columnSpanFull()
                ->extraInputAttributes(['dir' => 'ltr'])
                ->formatStateUsing(fn ($state) => $state ? json_encode($state) : null)
                ->dehydrateStateUsing(fn ($state) => filled($state) ? json_decode((string) $state, true) : null)
                ->rule(fn () => function (string $attribute, $value, \Closure $fail) {
                    if (blank($value)) {
                        return;
                    }
                    $p = json_decode((string) $value, true);
                    if (! is_array($p) || count($p) < 3 || collect($p)->contains(fn ($pt) => ! is_array($pt) || count($pt) !== 2 || ! is_numeric($pt[0]) || ! is_numeric($pt[1]))) {
                        $fail(__('admin.help.polygon_invalid'));
                    }
                }),
            Toggle::make('is_active')->label(__('admin.fields.is_active'))->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable()->sortable(),
                TextColumn::make('delivery_fee')->label(__('admin.fields.delivery_fee'))->formatStateUsing(fn ($state) => Money::format($state))->sortable(),
                TextColumn::make('orders_count')->label(__('admin.fields.orders_count'))->counts('orders')->sortable(),
                IconColumn::make('polygon')->label(__('admin.fields.polygon'))->boolean()->state(fn (Zone $z) => ! empty($z->polygon)),
                IconColumn::make('is_active')->label(__('admin.fields.is_active'))->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageZones::route('/')];
    }
}
