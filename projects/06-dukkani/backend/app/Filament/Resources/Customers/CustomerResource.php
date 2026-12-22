<?php

namespace App\Filament\Resources\Customers;

use App\Actions\Ledger\RecordAdjustment;
use App\Actions\Ledger\RecordPayment;
use App\Exceptions\BusinessRuleException;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopedToShop;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Customers\Pages\ViewCustomer;
use App\Filament\Resources\Customers\RelationManagers\LedgerEntriesRelationManager;
use App\Filament\Support\Fmt;
use App\Models\Customer;
use App\Models\ExchangeRate;
use App\Support\Money;
use App\Support\Statement;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Customers & debts: the credit book. Balances are always Σ ledger entries. */
class CustomerResource extends Resource
{
    use LocalizedResource, ScopedToShop;

    protected static ?string $model = Customer::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    protected static function labelKey(): string
    {
        return 'customer';
    }

    protected static function groupKey(): string
    {
        return 'daily';
    }

    public static function getEloquentQuery(): Builder
    {
        $q = parent::getEloquentQuery();

        return $q->where('customers.shop_id', auth()->user()?->shop_id ?? 0)->select('customers.*')->withBalance();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(120),
            TextInput::make('phone')->label(__('admin.fields.phone'))->tel()->regex('/^(05\d{8}|\+[1-9]\d{7,14})$/')->extraInputAttributes(['dir' => 'ltr']),
            Fmt::moneyInput('credit_limit_minor', __('admin.fields.credit_limit'))->helperText(__('admin.fields.credit_limit_help'))
                ->default(number_format(config('dukkani.default_credit_limit_minor') / 100, 2, '.', '')),
            Textarea::make('notes')->label(__('admin.fields.notes'))->columnSpanFull(),
        ])->columns(3);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([View::make('filament.customers.account')->columnSpanFull()]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('balance_minor', 'desc')
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable()->sortable(),
                TextColumn::make('phone')->label(__('admin.fields.phone'))->searchable(),
                TextColumn::make('balance_minor')->label(__('admin.fields.balance'))->sortable()->weight('bold')
                    ->formatStateUsing(fn ($state) => Fmt::money((int) $state))
                    ->color(fn (Customer $record) => match (true) {
                        $record->credit_limit_minor !== null && $record->balanceMinor() > $record->credit_limit_minor => 'danger',
                        $record->balanceMinor() > 0 => null,
                        default => 'success',
                    }),
                TextColumn::make('credit_limit_minor')->label(__('admin.fields.credit_limit'))
                    ->formatStateUsing(fn ($state) => Fmt::money($state))->placeholder(__('admin.fields.no_limit')),
                TextColumn::make('updated_at')->label(__('admin.fields.updated_at'))->since()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('in_debt')->label(__('admin.filters.in_debt'))->query(fn (Builder $query) => $query->inDebt())->default(),
                Filter::make('over_limit')->label(__('admin.filters.over_limit'))->query(fn (Builder $query) => $query->whereNotNull('credit_limit_minor')
                    ->whereRaw('(select COALESCE(SUM(amount_minor),0) from ledger_entries where ledger_entries.customer_id = customers.id) > credit_limit_minor')),
            ])
            ->recordActions([
                self::paymentAction(),
                self::whatsappAction(),
                ViewAction::make(),
                EditAction::make()->color('gray'),
            ]);
    }

    public static function paymentAction(): Action
    {
        return Action::make('payment')->label(__('admin.actions.record_payment'))->icon(Heroicon::OutlinedBanknotes)
            ->schema([
                Radio::make('currency')->label(__('admin.fields.currency'))->options(['ILS' => '₪ '.__('enums.currency.ILS'), 'USD' => '$ '.__('enums.currency.USD')])
                    ->default('ILS')->inline()->live(),
                TextInput::make('amount')->label(__('admin.fields.amount'))->required()->regex('/^\d+(\.\d{1,2})?$/')->extraInputAttributes(['dir' => 'ltr']),
                TextInput::make('rate')->label(__('admin.fields.usd_rate'))->regex('/^\d+(\.\d{1,6})?$/')
                    ->default(fn () => ExchangeRate::rateOn(auth()->user()->shop_id, now('Asia/Gaza')->toDateString()))
                    ->visible(fn (Get $get) => $get('currency') === 'USD')->required(fn (Get $get) => $get('currency') === 'USD'),
                TextInput::make('note')->label(__('admin.fields.notes'))->maxLength(255),
            ])
            ->action(function (Customer $record, array $data) {
                try {
                    app(RecordPayment::class)->handle($record, auth()->user(), [
                        'amount_minor' => Money::parse($data['amount']),
                        'currency' => $data['currency'] ?? 'ILS',
                        'exchange_rate' => $data['rate'] ?? null,
                        'note' => $data['note'] ?? null,
                    ]);
                    Notification::make()->success()->title(__('admin.messages.payment_saved', ['balance' => Fmt::money($record->balanceMinor())]))->send();
                } catch (BusinessRuleException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                }
            });
    }

    public static function adjustmentAction(): Action
    {
        return Action::make('adjustment')->label(__('admin.actions.adjustment'))->icon(Heroicon::OutlinedPencilSquare)->color('gray')
            ->schema([
                Select::make('direction')->label(__('admin.fields.direction'))->required()->default('add')
                    ->options(['add' => __('admin.fields.adjust_add'), 'sub' => __('admin.fields.adjust_sub')]),
                TextInput::make('amount')->label(__('admin.fields.amount'))->required()->regex('/^\d+(\.\d{1,2})?$/')->extraInputAttributes(['dir' => 'ltr']),
                TextInput::make('note')->label(__('admin.fields.reason'))->required()->maxLength(255),
            ])
            ->action(function (Customer $record, array $data) {
                $amount = Money::parse($data['amount']) * ($data['direction'] === 'sub' ? -1 : 1);
                try {
                    app(RecordAdjustment::class)->handle($record, auth()->user(), $amount, $data['note']);
                    Notification::make()->success()->title(__('admin.messages.saved'))->send();
                } catch (BusinessRuleException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                }
            });
    }

    public static function whatsappAction(): Action
    {
        return Action::make('whatsapp')->label(__('admin.actions.whatsapp'))->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)->color('gray')
            ->visible(fn (Customer $record) => filled($record->phone))
            ->url(fn (Customer $record) => Statement::whatsappUrl($record), shouldOpenInNewTab: true);
    }

    public static function getRelations(): array
    {
        return [LedgerEntriesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCustomers::route('/'),
            'view' => ViewCustomer::route('/{record}'),
        ];
    }
}
