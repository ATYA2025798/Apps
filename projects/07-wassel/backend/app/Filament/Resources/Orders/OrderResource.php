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
use App\Models\OrderEvent;
use App\Models\Zone;
use App\Support\Clock;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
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
                TextColumn::make('number')->label(__('admin.fields.number'))->searchable()->sortable()->weight('bold')
                    ->description(fn (Order $o) => $o->created_at->setTimezone(Clock::TZ)->format('m-d H:i')),
                TextColumn::make('merchant.name')->label(__('admin.fields.merchant'))->visible($staff)->toggleable(),
                TextColumn::make('customer.name')->label(__('admin.fields.customer'))
                    ->description(fn (Order $o) => $o->customer?->phone)
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))),
                TextColumn::make('zone.name')->label(__('admin.fields.zone'))
                    ->description(fn (Order $o) => str($o->address?->description)->limit(40)),
                TextColumn::make('status')->label(__('admin.fields.status'))->badge(),
                TextColumn::make('driver.name')->label(__('admin.fields.driver'))->placeholder('—'),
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
                ViewAction::make(),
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
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])->schema([
                Section::make(__('admin.sections.order'))->columnSpan(['lg' => 2])->columns(2)->schema([
                    TextEntry::make('number')->label(__('admin.fields.number'))->weight('bold')->copyable(),
                    TextEntry::make('status')->label(__('admin.fields.status'))->badge(),
                    TextEntry::make('merchant.name')->label(__('admin.fields.merchant')),
                    TextEntry::make('driver.name')->label(__('admin.fields.driver'))->placeholder('—'),
                    TextEntry::make('customer.name')->label(__('admin.fields.customer')),
                    TextEntry::make('customer.phone')->label(__('admin.fields.customer_phone'))->extraAttributes(['dir' => 'ltr']),
                    TextEntry::make('zone.name')->label(__('admin.fields.zone')),
                    TextEntry::make('address.description')->label(__('admin.fields.address_description'))
                        ->url(fn (Order $o) => $o->address?->mapsUrl(), true)->weight('bold'),
                    TextEntry::make('notes')->label(__('admin.fields.notes'))->placeholder('—')->columnSpanFull(),
                    TextEntry::make('failure_reason')->label(__('admin.fields.failure_reason'))->badge()->placeholder('—'),
                    TextEntry::make('attempts')->label(__('admin.fields.attempts')),
                ]),
                Section::make(__('admin.sections.money'))->columnSpan(1)->schema([
                    TextEntry::make('cod_amount')->label(__('admin.fields.cod_amount'))->formatStateUsing(fn ($state) => Money::format($state)),
                    TextEntry::make('delivery_fee')->label(__('admin.fields.delivery_fee'))->formatStateUsing(fn ($state, Order $o) => Money::format($state).' — '.$o->fee_payer->label()),
                    TextEntry::make('to_collect')->label(__('admin.fields.amount_to_collect'))->state(fn (Order $o) => Money::format($o->amountToCollect()))->weight('bold'),
                    TextEntry::make('collected_amount')->label(__('admin.fields.collected_amount'))->formatStateUsing(fn ($state) => Money::format($state))->placeholder('—'),
                    TextEntry::make('return_fee')->label(__('admin.fields.return_fee'))->formatStateUsing(fn ($state) => Money::format($state))->visible(fn (Order $o) => $o->return_fee > 0),
                    TextEntry::make('driver_commission')->label(__('admin.fields.driver_commission'))->formatStateUsing(fn ($state) => Money::format($state))->visible(fn () => auth()->user()->isStaff()),
                    TextEntry::make('merchant_net')->label(__('admin.fields.merchant_net'))->state(fn (Order $o) => $o->status->isFinal() ? Money::format($o->merchantNet()) : '—'),
                    TextEntry::make('driverSettlement.id')->label(__('admin.fields.driver_settlement'))->placeholder('—')->visible(fn () => auth()->user()->isStaff())
                        ->formatStateUsing(fn ($state, Order $o) => '#'.$state.' — '.$o->driverSettlement?->status->label()),
                    TextEntry::make('merchantSettlement.id')->label(__('admin.fields.merchant_settlement'))->placeholder('—')
                        ->formatStateUsing(fn ($state, Order $o) => '#'.$state.' — '.$o->merchantSettlement?->status->label()),
                ]),
            ]),
            Section::make(__('admin.sections.proof'))->columns(2)->visible(fn (Order $o) => $o->proof !== null)->schema([
                TextEntry::make('proof.recipient_name')->label(__('admin.fields.recipient_name')),
                ImageEntry::make('proof_photo')->label(__('admin.fields.photo'))->imageHeight(220)
                    ->extraImgAttributes(['style' => 'max-width:100%;object-fit:contain'])
                    ->state(function (Order $o) {
                        $e = $o->events()->reorder()->where('status', OrderStatus::Delivered)->whereNotNull('photo_path')->latest('id')->first();

                        return $e ? route('media.event', $e) : null;
                    })->placeholder(__('admin.fields.no_photo')),
            ]),
            Section::make(__('admin.sections.timeline'))->schema([
                RepeatableEntry::make('events')->hiddenLabel()->contained(false)->columns(5)->schema([
                    TextEntry::make('status')->hiddenLabel()->badge(),
                    TextEntry::make('happened_at')->hiddenLabel()->formatStateUsing(fn ($state) => $state->setTimezone(Clock::TZ)->format('Y-m-d H:i')),
                    TextEntry::make('actor.name')->hiddenLabel()->placeholder(fn (OrderEvent $e) => $e->driver?->name ?? '—'),
                    TextEntry::make('reason')->hiddenLabel()->placeholder('')->formatStateUsing(fn ($state, OrderEvent $e) => $e->reason?->label()),
                    TextEntry::make('note')->hiddenLabel()->placeholder('')
                        ->url(fn (OrderEvent $e) => $e->photo_path ? route('media.event', $e) : null, true)
                        ->formatStateUsing(fn ($state, OrderEvent $e) => trim(($state ?? '').($e->photo_path ? ' 📷' : ''))),
                ]),
            ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            'view' => ViewOrder::route('/{record}'),
        ];
    }
}
