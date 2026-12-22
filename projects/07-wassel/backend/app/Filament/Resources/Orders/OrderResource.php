<?php

namespace App\Filament\Resources\Orders;

use App\Enums\FeePayer;
use App\Enums\OrderStatus;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopesToUser;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Filament\Support\OrderForm;
use App\Models\Driver;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\Zone;
use App\Support\Clock;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OrderResource extends Resource
{
    use LocalizedResource, ScopesToUser;

    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'number';

    protected static function labelKey(): string
    {
        return 'order';
    }

    protected static function groupKey(): string
    {
        return 'operations';
    }

    public static function canEdit($record): bool
    {
        return false; // status changes go through actions; details are fixed once created
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components(OrderForm::components())->columns(1);
    }

    public static function table(Table $table): Table
    {
        $staff = auth()->user()?->isStaff() ?? false;

        return $table
            ->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['merchant', 'customer', 'address', 'zone', 'driver']))
            ->columns([
                TextColumn::make('number')->label(__('admin.fields.number'))->searchable()->sortable()->extraCellAttributes(['class' => 'wz-num'])
                    ->description(fn (Order $o) => $o->created_at->setTimezone(Clock::TZ)->format('m-d H:i')),
                TextColumn::make('merchant.name')->label(__('admin.fields.merchant'))->visible($staff)->toggleable(),
                TextColumn::make('customer.name')->label(__('admin.fields.customer'))
                    ->description(fn (Order $o) => $o->customer?->phone)
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))),
                TextColumn::make('zone.name')->label(__('admin.fields.zone'))
                    ->description(fn (Order $o) => str($o->address?->description)->limit(30)),
                TextColumn::make('status')->label(__('admin.fields.status'))->badge(),
                TextColumn::make('driver.name')->label(__('admin.fields.driver'))->placeholder(''),
                TextColumn::make('to_collect')->label(__('admin.fields.amount_to_collect'))
                    ->state(fn (Order $o) => Money::format($o->amountToCollect()))
                    ->description(fn (Order $o) => __('admin.fields.fee_short', ['fee' => Money::format($o->delivery_fee), 'payer' => $o->fee_payer->label()])),
                TextColumn::make('attempts')->label(__('admin.fields.attempts'))->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')->label(__('admin.fields.updated_at'))->since()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('today')->label(__('admin.filters.today'))
                    ->query(fn (Builder $query) => $query->where('created_at', '>=', Clock::at(Clock::today(), '00:00'))),
                SelectFilter::make('status')->label(__('admin.fields.status'))->options(OrderStatus::class)->multiple(),
                SelectFilter::make('merchant_id')->label(__('admin.fields.merchant'))->visible($staff)
                    ->options(fn () => Merchant::query()->orderBy('name')->pluck('name', 'id')),
                SelectFilter::make('driver_id')->label(__('admin.fields.driver'))->visible($staff)
                    ->options(fn () => Driver::query()->orderBy('name')->pluck('name', 'id')),
                SelectFilter::make('zone_id')->label(__('admin.fields.zone'))->options(fn () => Zone::query()->orderBy('name')->pluck('name', 'id')),
                SelectFilter::make('fee_payer')->label(__('admin.fields.fee_payer'))->options(FeePayer::class),
                Filter::make('range')->schema([
                    DatePicker::make('from')->label(__('admin.filters.date_from')),
                    DatePicker::make('to')->label(__('admin.filters.date_to')),
                ])->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn ($q, $v) => $q->where('created_at', '>=', Clock::at(substr((string) $v, 0, 10), '00:00')))
                    ->when($data['to'] ?? null, fn ($q, $v) => $q->where('created_at', '<', Clock::at(substr((string) $v, 0, 10), '00:00')->addDay()))),
            ])
            ->recordActions([
                OrderActions::assign(),
                ActionGroup::make([
                    OrderActions::unassign(),
                    OrderActions::returnToMerchant(),
                    OrderActions::shareTracking(),
                    OrderActions::openTracking(),
                    DeleteAction::make()->label(__('admin.actions.cancel_order')),
                ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([View::make('filament.orders.order')])->columns(1);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            'view' => ViewOrder::route('/{record}'),
        ];
    }
}
