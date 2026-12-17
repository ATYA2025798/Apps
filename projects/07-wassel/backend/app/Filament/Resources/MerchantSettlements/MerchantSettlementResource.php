<?php

namespace App\Filament\Resources\MerchantSettlements;

use App\Actions\Settlements\CreateMerchantSettlement;
use App\Actions\Settlements\MarkMerchantSettlementPaid;
use App\Enums\MerchantSettlementStatus;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopesToUser;
use App\Filament\Resources\MerchantSettlements\Pages\ListMerchantSettlements;
use App\Filament\Resources\MerchantSettlements\Pages\ViewMerchantSettlement;
use App\Filament\Support\RunsActions;
use App\Models\Merchant;
use App\Models\MerchantSettlement;
use App\Models\Order;
use App\Support\Clock;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** What the company owes each merchant: COD collected − merchant-paid fees − return fees (spec §2). */
class MerchantSettlementResource extends Resource
{
    use LocalizedResource, ScopesToUser;

    protected static ?string $model = MerchantSettlement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static ?int $navigationSort = 11;

    protected static function labelKey(): string
    {
        return 'merchant_settlement';
    }

    protected static function groupKey(): string
    {
        return 'finance';
    }

    public static function createAction(): Action
    {
        return Action::make('createSettlement')->label(__('admin.actions.new_merchant_settlement'))->icon(Heroicon::OutlinedPlus)
            ->visible(fn () => auth()->user()->can('create', MerchantSettlement::class))
            ->modalDescription(__('admin.help.merchant_settlement'))
            ->schema([
                Select::make('merchant_id')->label(__('admin.fields.merchant'))->required()->searchable()
                    ->options(fn () => Merchant::query()->orderBy('name')->pluck('name', 'id')),
                DatePicker::make('from')->label(__('admin.filters.date_from'))->required()->default(Clock::now()->subDays(7)->toDateString()),
                DatePicker::make('to')->label(__('admin.filters.date_to'))->required()->default(Clock::today()),
            ])
            ->action(fn (array $data) => RunsActions::run(fn () => app(CreateMerchantSettlement::class)->handle(
                Merchant::query()->findOrFail($data['merchant_id']), substr((string) $data['from'], 0, 10), substr((string) $data['to'], 0, 10), auth()->user()
            ), __('admin.notify.merchant_settlement_created')));
    }

    public static function markPaidAction(): Action
    {
        return Action::make('markPaid')->label(__('admin.actions.mark_paid'))->icon(Heroicon::OutlinedCheckBadge)->color('success')
            ->visible(fn (MerchantSettlement $record) => auth()->user()->can('markPaid', $record))
            ->schema([TextInput::make('reference')->label(__('admin.fields.payment_reference'))->maxLength(120)])
            ->action(fn (MerchantSettlement $record, array $data) => RunsActions::run(
                fn () => app(MarkMerchantSettlementPaid::class)->handle($record, $data['reference'] ?? null), __('admin.notify.paid')));
    }

    public static function table(Table $table): Table
    {
        $money = fn ($state) => Money::format($state);
        $staff = auth()->user()?->isStaff() ?? false;

        return $table->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with('merchant'))
            ->columns([
                TextColumn::make('id')->label('#'),
                TextColumn::make('merchant.name')->label(__('admin.fields.merchant'))->searchable()->visible($staff),
                TextColumn::make('period')->label(__('admin.fields.period'))
                    ->state(fn (MerchantSettlement $s) => $s->period_from->format('m-d').' → '.$s->period_to->format('m-d')),
                TextColumn::make('status')->label(__('admin.fields.status'))->badge(),
                TextColumn::make('orders_count')->label(__('admin.fields.orders_count')),
                TextColumn::make('cod_collected')->label(__('admin.fields.cod_collected'))->formatStateUsing($money),
                TextColumn::make('fees_deducted')->label(__('admin.fields.fees_deducted'))->formatStateUsing($money),
                TextColumn::make('return_fees')->label(__('admin.fields.return_fees'))->formatStateUsing($money),
                TextColumn::make('payable')->label(__('admin.fields.payable'))->formatStateUsing($money)->weight('bold')
                    ->color(fn ($state) => $state < 0 ? 'danger' : null),
                TextColumn::make('paid_at')->label(__('admin.fields.paid_at'))->date('Y-m-d', Clock::TZ)->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('admin.fields.status'))->options(MerchantSettlementStatus::class),
                SelectFilter::make('merchant_id')->label(__('admin.fields.merchant'))->visible($staff)
                    ->options(fn () => Merchant::query()->orderBy('name')->pluck('name', 'id')),
            ])
            ->recordActions([ViewAction::make(), static::markPaidAction()]);
    }

    public static function infolist(Schema $schema): Schema
    {
        $money = fn ($state) => Money::format($state);

        return $schema->components([
            Section::make(__('admin.sections.settlement'))->columns(4)->schema([
                TextEntry::make('merchant.name')->label(__('admin.fields.merchant')),
                TextEntry::make('period_from')->label(__('admin.filters.date_from'))->date('Y-m-d'),
                TextEntry::make('period_to')->label(__('admin.filters.date_to'))->date('Y-m-d'),
                TextEntry::make('status')->label(__('admin.fields.status'))->badge(),
                TextEntry::make('cod_collected')->label(__('admin.fields.cod_collected'))->formatStateUsing($money),
                TextEntry::make('fees_deducted')->label(__('admin.fields.fees_deducted'))->formatStateUsing($money),
                TextEntry::make('return_fees')->label(__('admin.fields.return_fees'))->formatStateUsing($money),
                TextEntry::make('payable')->label(__('admin.fields.payable'))->formatStateUsing($money)->weight('bold'),
                TextEntry::make('paid_at')->label(__('admin.fields.paid_at'))->dateTime('Y-m-d H:i', Clock::TZ)->placeholder('—'),
                TextEntry::make('payment_reference')->label(__('admin.fields.payment_reference'))->placeholder('—'),
            ]),
            Section::make(__('admin.resources.order.many'))->schema([
                RepeatableEntry::make('orders')->hiddenLabel()->contained(false)->columns(5)->schema([
                    TextEntry::make('number')->hiddenLabel(),
                    TextEntry::make('status')->hiddenLabel()->badge(),
                    TextEntry::make('cod_amount')->hiddenLabel()->formatStateUsing($money)->prefix('COD '),
                    TextEntry::make('fee')->hiddenLabel()->state(fn (Order $o) => $o->delivery_fee)->formatStateUsing(fn ($state, Order $o) => Money::format($state).' — '.$o->fee_payer->label()),
                    TextEntry::make('net')->hiddenLabel()->state(fn (Order $o) => Money::format($o->merchantNet()))->weight('bold'),
                ]),
            ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMerchantSettlements::route('/'),
            'view' => ViewMerchantSettlement::route('/{record}'),
        ];
    }
}
