<?php

namespace App\Filament\Resources\Devices;

use App\Actions\Tickets\FindActiveWarranty;
use App\Enums\DeviceType;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Devices\Pages\ManageDevices;
use App\Models\Customer;
use App\Models\Device;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class DeviceResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Device::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDevicePhoneMobile;

    protected static ?int $navigationSort = 2;

    protected static function labelKey(): string
    {
        return 'device';
    }

    protected static function groupKey(): string
    {
        return 'people';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('customer_id')->label(__('admin.fields.customer'))->required()->searchable()
                ->getSearchResultsUsing(fn (string $search) => Customer::query()->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%")->limit(20)->pluck('name', 'id')->all())
                ->getOptionLabelUsing(fn ($value) => Customer::query()->find($value)?->name),
            Select::make('type')->label(__('admin.fields.type'))->options(DeviceType::class)->required(),
            TextInput::make('brand')->label(__('admin.fields.brand'))->required()->maxLength(60),
            TextInput::make('model')->label(__('admin.fields.model'))->required()->maxLength(80),
            TextInput::make('imei')->label(__('admin.fields.imei'))->maxLength(20)->extraInputAttributes(['dir' => 'ltr'])
                ->dehydrateStateUsing(fn ($state) => FindActiveWarranty::normalize($state)),
            TextInput::make('serial')->label(__('admin.fields.serial'))->maxLength(60)->extraInputAttributes(['dir' => 'ltr']),
            TextInput::make('color')->label(__('admin.fields.color'))->maxLength(40),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('customer')->withCount(['warranties as active_warranties_count' => fn ($w) => $w->where('ends_at', '>', now())]))
            ->columns([
                TextColumn::make('type')->label(__('admin.fields.type'))->badge(),
                TextColumn::make('brand')->label(__('admin.fields.brand'))->searchable()->sortable(),
                TextColumn::make('model')->label(__('admin.fields.model'))->searchable()->sortable(),
                TextColumn::make('imei')->label(__('admin.fields.imei'))->searchable()->copyable()->placeholder('—'),
                TextColumn::make('serial')->label(__('admin.fields.serial'))->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('customer.name')->label(__('admin.fields.customer'))->description(fn (Device $record) => $record->customer?->phone),
                TextColumn::make('tickets_count')->counts('tickets')->label(__('admin.fields.tickets_count'))->sortable(),
                IconColumn::make('active_warranties_count')->label(__('admin.fields.under_warranty'))->boolean()
                    ->state(fn (Device $record) => ($record->active_warranties_count ?? 0) > 0),
            ])
            ->filters([
                SelectFilter::make('type')->label(__('admin.fields.type'))->options(DeviceType::class),
                SelectFilter::make('brand')->label(__('admin.fields.brand'))->options(fn () => Device::query()->distinct()->orderBy('brand')->pluck('brand', 'brand')->all()),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageDevices::route('/')];
    }
}
