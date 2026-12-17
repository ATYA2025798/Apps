<?php

namespace App\Filament\Resources\Drivers;

use App\Enums\DriverStatus;
use App\Enums\Role;
use App\Enums\VehicleType;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Drivers\Pages\ManageDrivers;
use App\Models\Driver;
use App\Models\User;
use App\Support\Money;
use App\Support\Phone;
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
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class DriverResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Driver::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static ?int $navigationSort = 32;

    protected static ?string $recordTitleAttribute = 'name';

    protected static function labelKey(): string
    {
        return 'driver';
    }

    protected static function groupKey(): string
    {
        return 'setup';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(120),
            TextInput::make('phone')->label(__('admin.fields.phone'))->tel()->required()->regex(Phone::ANY_REGEX)->unique(ignoreRecord: true)->extraInputAttributes(['dir' => 'ltr'])
                ->helperText(__('admin.help.driver_phone')),
            Select::make('vehicle_type')->label(__('admin.fields.vehicle_type'))->options(VehicleType::class)->required()->default(VehicleType::Motorcycle->value),
            TextInput::make('vehicle_plate')->label(__('admin.fields.vehicle_plate'))->maxLength(20),
            TextInput::make('commission_percent')->label(__('admin.fields.commission_percent'))->numeric()->integer()->minValue(0)->maxValue(100)->suffix('%')
                ->required()->default(config('wassel.default_commission_percent')),
            TextInput::make('password')->label(__('admin.fields.app_password'))->password()->revealable()->minLength(8)
                ->required(fn (string $operation) => $operation === 'create')->dehydrated(fn (?string $state) => filled($state))
                ->helperText(fn (string $operation) => $operation === 'edit' ? __('admin.fields.password_help') : null),
            Toggle::make('is_active')->label(__('admin.fields.is_active'))->default(true),
        ])->columns(2);
    }

    /** Driver profile + its app login (role driver, same phone). */
    public static function save(array $data, ?Driver $record = null): Driver
    {
        $password = $data['password'] ?? null;
        unset($data['password']);
        $record ??= new Driver(['status' => DriverStatus::Offline]);
        $record->fill($data)->save();

        $user = $record->user ?? User::query()->where('phone', $record->phone)->first() ?? new User;
        $user->fill(['name' => $record->name, 'phone' => $record->phone, 'is_active' => $record->is_active]);
        if ($password) {
            $user->password = $password;
        }
        $user->save();
        $user->syncRoles([Role::Driver->value]);
        if ($record->user_id !== $user->id) {
            $record->user_id = $user->id;
            $record->save();
        }

        return $record->setRelation('user', $user);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('name')
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount('activeOrders')->with('openSettlement'))
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable()->sortable()->description(fn (Driver $d) => $d->vehicle_type->label()),
                TextColumn::make('phone')->label(__('admin.fields.phone'))->searchable(),
                TextColumn::make('status')->label(__('admin.fields.status'))->badge(),
                TextColumn::make('active_orders_count')->label(__('admin.fields.active_orders')),
                TextColumn::make('custody')->label(__('admin.fields.custody_now'))->state(fn (Driver $d) => Money::format($d->openSettlement?->expected_handover ?? 0)),
                TextColumn::make('commission_percent')->label(__('admin.fields.commission_percent'))->suffix('%'),
                TextColumn::make('last_location_at')->label(__('admin.fields.last_location'))->since()->placeholder('—')->toggleable(),
                IconColumn::make('is_active')->label(__('admin.fields.is_active'))->boolean(),
            ])
            ->filters([SelectFilter::make('status')->label(__('admin.fields.status'))->options(DriverStatus::class)])
            ->recordActions([
                EditAction::make()->using(fn (Driver $record, array $data) => static::save($data, $record)),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageDrivers::route('/')];
    }
}
