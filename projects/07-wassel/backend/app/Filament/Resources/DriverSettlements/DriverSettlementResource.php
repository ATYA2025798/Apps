<?php

namespace App\Filament\Resources\DriverSettlements;

use App\Actions\Settlements\CloseDriverSettlement;
use App\Actions\Settlements\DriverCustody;
use App\Enums\DriverSettlementStatus;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopesToUser;
use App\Filament\Resources\DriverSettlements\Pages\ListDriverSettlements;
use App\Filament\Resources\DriverSettlements\Pages\ViewDriverSettlement;
use App\Filament\Support\RunsActions;
use App\Models\Driver;
use App\Models\DriverSettlement;
use App\Support\Clock;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** Spec §3: the driver's daily cash settlement — collected, fees, commission, to hand over, received, difference. */
class DriverSettlementResource extends Resource
{
    use LocalizedResource, ScopesToUser;

    protected static ?string $model = DriverSettlement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?int $navigationSort = 10;

    protected static function labelKey(): string
    {
        return 'driver_settlement';
    }

    protected static function groupKey(): string
    {
        return 'finance';
    }

    public static function getNavigationBadge(): ?string
    {
        $n = DriverSettlement::query()->where('status', DriverSettlementStatus::Open)->where('orders_count', '>', 0)->count();

        return $n ? (string) $n : null;
    }

    public static function closeAction(): Action
    {
        return Action::make('close')->label(__('admin.actions.receive_cash'))->icon(Heroicon::OutlinedBanknotes)->color('primary')
            ->visible(fn (DriverSettlement $record) => auth()->user()->can('close', $record))
            ->fillForm(fn (DriverSettlement $record) => ['received' => Money::toMajor(app(DriverCustody::class)->recalculate($record)->expected_handover)])
            ->modalDescription(function (DriverSettlement $record) {
                $text = __($record->expected_handover < 0 ? 'admin.help.close_settlement_owed' : 'admin.help.close_settlement', [
                    'collected' => Money::format($record->collected_total), 'commission' => Money::format($record->driver_commission),
                    'expected' => Money::format(abs($record->expected_handover)),
                ]);
                $open = $record->driver->activeOrders()->count();

                return $open ? $text.' '.trans_choice('admin.help.close_with_open_orders', $open) : $text;
            })
            ->schema([
                TextInput::make('received')->label(__('admin.fields.received_amount'))->numeric()->required()->suffix('₪')->live(debounce: 400)
                    ->minValue(fn (DriverSettlement $record) => min(0, Money::toMajor($record->expected_handover)))
                    ->helperText(fn (Get $get, DriverSettlement $record) => __('admin.help.difference', [
                        'diff' => Money::format(Money::toMinor($get('received')) - $record->expected_handover),
                    ])),
                Textarea::make('notes')->label(__('admin.fields.notes'))->rows(2)
                    // Same rule as the driver in the app: an amount that does not match needs a reason.
                    ->required(fn (Get $get, DriverSettlement $record) => filled($get('received')) && Money::toMinor($get('received')) !== $record->expected_handover),
            ])
            ->action(fn (DriverSettlement $record, array $data) => RunsActions::run(
                fn () => app(CloseDriverSettlement::class)->handle($record, Money::toMinor($data['received']), auth()->user(), $data['notes'] ?? null),
                __('admin.notify.settlement_closed'),
            ));
    }

    public static function table(Table $table): Table
    {
        $money = fn ($state) => Money::format($state);

        return $table->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with('driver'))
            ->columns([
                TextColumn::make('id')->label('#')->sortable(),
                TextColumn::make('date')->label(__('admin.fields.date'))->date('Y-m-d')->sortable(),
                TextColumn::make('driver.name')->label(__('admin.fields.driver'))->searchable(),
                TextColumn::make('status')->label(__('admin.fields.status'))->badge(),
                TextColumn::make('orders_count')->label(__('admin.fields.orders_count')),
                TextColumn::make('collected_total')->label(__('admin.fields.collected_total'))->formatStateUsing($money),
                TextColumn::make('driver_commission')->label(__('admin.fields.driver_commission'))->formatStateUsing($money),
                TextColumn::make('expected_handover')->label(__('admin.fields.expected_handover'))->formatStateUsing($money)->weight('bold'),
                TextColumn::make('received_amount')->label(__('admin.fields.received_amount'))->formatStateUsing($money)->placeholder('')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('difference')->label(__('admin.fields.difference'))->formatStateUsing($money)->placeholder('')
                    ->color(fn ($state) => $state === null || $state === 0 ? 'gray' : ($state < 0 ? 'danger' : 'success')),
                TextColumn::make('closed_at')->label(__('admin.fields.closed_at'))->dateTime('m-d H:i', Clock::TZ)->placeholder('')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('admin.fields.status'))->options(DriverSettlementStatus::class),
                SelectFilter::make('driver_id')->label(__('admin.fields.driver'))->options(fn () => Driver::query()->orderBy('name')->pluck('name', 'id')),
            ])
            ->recordActions([static::closeAction()]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([View::make('filament.settlements.driver')])->columns(1);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDriverSettlements::route('/'),
            'view' => ViewDriverSettlement::route('/{record}'),
        ];
    }
}
