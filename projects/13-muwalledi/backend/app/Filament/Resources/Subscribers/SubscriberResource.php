<?php

namespace App\Filament\Resources\Subscribers;

use App\Actions\Ledger\RecordAdjustment;
use App\Actions\Ledger\RecordPayment;
use App\Actions\Meters\ReplaceMeter;
use App\Actions\Readings\RecordReading;
use App\Actions\Service\CreateServiceOrder;
use App\Enums\BillingType;
use App\Enums\Currency;
use App\Enums\PaymentMethod;
use App\Enums\ReadingSource;
use App\Enums\Role;
use App\Enums\ServiceOrderType;
use App\Enums\SubscriberCategory;
use App\Enums\SubscriberStatus;
use App\Exceptions\BusinessRuleException;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Subscribers\Pages\CreateSubscriber;
use App\Filament\Resources\Subscribers\Pages\EditSubscriber;
use App\Filament\Resources\Subscribers\Pages\ListSubscribers;
use App\Filament\Resources\Subscribers\Pages\ViewSubscriber;
use App\Filament\Resources\Subscribers\RelationManagers\BillsRelationManager;
use App\Filament\Resources\Subscribers\RelationManagers\LedgerEntriesRelationManager;
use App\Filament\Resources\Subscribers\RelationManagers\ReadingsRelationManager;
use App\Filament\Support\Fmt;
use App\Messaging\MessagingChannel;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\Subscriber;
use App\Models\User;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** Subscribers with balances (Σ ledger). Payments, adjustments, meter work and disconnect requests start here. */
class SubscriberResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Subscriber::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    protected static function labelKey(): string
    {
        return 'subscriber';
    }

    protected static function groupKey(): string
    {
        return 'daily';
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'account_no', 'phone'];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->select('subscribers.*')->withBalance();
    }

    private static function val(mixed $v): ?string
    {
        return $v instanceof BackedEnum ? (string) $v->value : $v;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('admin.sections.identity'))->columns(3)->schema([
                TextInput::make('account_no')->label(__('admin.fields.account_no'))->required()->maxLength(20)->unique(ignoreRecord: true)
                    ->default(fn () => sprintf('S%04d', (Subscriber::withTrashed()->max('id') ?? 0) + 1))->extraInputAttributes(['dir' => 'ltr']),
                TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(120),
                TextInput::make('phone')->label(__('admin.fields.phone'))->regex('/^(05\d{8}|\+[1-9]\d{7,14})$/')->extraInputAttributes(['dir' => 'ltr']),
                TextInput::make('address')->label(__('admin.fields.address'))->maxLength(190)->columnSpan(2),
                Select::make('status')->label(__('admin.fields.status'))->options(SubscriberStatus::class)->default('active')->required()
                    ->helperText(__('admin.help.status')),
            ]),
            Section::make(__('admin.sections.connection'))->columns(3)->schema([
                Select::make('line_id')->label(__('admin.fields.line'))->relationship('line', 'name')->required()->preload()->searchable(),
                TextInput::make('route_order')->label(__('admin.fields.route_order'))->numeric()->integer()->minValue(0)->default(0),
                Select::make('category')->label(__('admin.fields.category'))->options(SubscriberCategory::class)->required()->default('residential'),
                Select::make('billing_type')->label(__('admin.fields.billing_type'))->options(BillingType::class)->required()->default('metered')->live(),
                TextInput::make('contracted_amperes')->label(__('admin.fields.contracted_amperes'))->numeric()->integer()->minValue(1)->maxValue(200)->suffix('A')
                    ->visible(fn (Get $get) => self::val($get('billing_type')) === 'ampere')
                    ->required(fn (Get $get) => self::val($get('billing_type')) === 'ampere'),
                TextInput::make('meter_serial')->label(__('admin.fields.meter_serial'))->maxLength(40)->dehydrated(false)
                    ->visibleOn('create')->visible(fn (Get $get) => self::val($get('billing_type')) === 'metered')
                    ->required(fn (Get $get, string $operation) => $operation === 'create' && self::val($get('billing_type')) === 'metered')
                    ->unique('meters', 'serial')->extraInputAttributes(['dir' => 'ltr']),
                TextInput::make('meter_start')->label(__('admin.fields.start_reading'))->numeric()->integer()->minValue(0)->default(0)->dehydrated(false)
                    ->visibleOn('create')->visible(fn (Get $get) => self::val($get('billing_type')) === 'metered')->suffix('kWh'),
                TextInput::make('lat')->label(__('admin.fields.lat'))->numeric()->minValue(-90)->maxValue(90),
                TextInput::make('lng')->label(__('admin.fields.lng'))->numeric()->minValue(-180)->maxValue(180),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(['default' => 1, 'lg' => 4])->components([
            Section::make()->columnSpan(['default' => 'full', 'lg' => 1])->schema([
                TextEntry::make('balance')->label(__('admin.fields.balance'))->weight('bold')->extraAttributes(['class' => 'mw-balance'])
                    ->state(fn (Subscriber $record) => Fmt::money($record->balance()))
                    ->color(fn (Subscriber $record) => $record->balance() > 0 ? 'danger' : 'success'),
                TextEntry::make('status')->label(__('admin.fields.status'))->badge(),
                TextEntry::make('latestReading.value')->label(__('admin.fields.last_reading'))->placeholder('-')->suffix(' kWh')
                    ->belowContent(fn (Subscriber $record) => $record->latestReading ? Fmt::local($record->latestReading->read_at, 'Y-m-d') : null),
            ]),
            Section::make()->columns(3)->columnSpan(['default' => 'full', 'lg' => 3])->schema([
                TextEntry::make('account_no')->label(__('admin.fields.account_no')),
                TextEntry::make('phone')->label(__('admin.fields.phone'))->placeholder('-'),
                TextEntry::make('line.name')->label(__('admin.fields.line')),
                TextEntry::make('line.collector.name')->label(__('admin.fields.collector'))->placeholder(__('admin.placeholders.unassigned')),
                TextEntry::make('billing_type')->label(__('admin.fields.billing_type'))->color('gray')
                    ->suffix(fn (Subscriber $record) => $record->contracted_amperes ? __('muwalledi.list_separator').$record->contracted_amperes.' A' : ''),
                TextEntry::make('category')->label(__('admin.fields.category'))->color('gray'),
                TextEntry::make('activeMeter.serial')->label(__('admin.fields.meter_serial'))->placeholder('-'),
                TextEntry::make('user.phone')->label(__('admin.fields.app_login'))->placeholder(__('admin.placeholders.no_login')),
                TextEntry::make('address')->label(__('admin.fields.address'))->placeholder('-'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('account_no')
            ->modifyQueryUsing(fn ($query) => $query->with(['line', 'latestReading']))
            ->columns([
                TextColumn::make('account_no')->label(__('admin.fields.account_no'))->searchable()->sortable(),
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable()->extraAttributes(['class' => 'mw-name'])->description(fn (Subscriber $r) => $r->address),
                TextColumn::make('phone')->label(__('admin.fields.phone'))->searchable()->toggleable(),
                TextColumn::make('line.name')->label(__('admin.fields.line'))->toggleable(),
                TextColumn::make('billing_type')->label(__('admin.fields.billing_type'))->color('gray'),
                TextColumn::make('status')->label(__('admin.fields.status'))->badge(),
                TextColumn::make('latestReading.value')->label(__('admin.fields.last_reading'))->placeholder('-')->toggleable(),
                TextColumn::make('balance_minor')->label(__('admin.fields.balance'))->sortable()->weight('semibold')
                    ->formatStateUsing(fn ($state) => Fmt::money((int) $state))
                    ->color(fn ($state) => match (true) {
                        (int) $state > Setting::int('disconnect_balance_threshold') => 'danger',
                        (int) $state > 0 => 'warning',
                        default => 'success',
                    }),
            ])
            ->filters([
                SelectFilter::make('line_id')->label(__('admin.fields.line'))->relationship('line', 'name'),
                SelectFilter::make('status')->label(__('admin.fields.status'))->options(SubscriberStatus::class),
                SelectFilter::make('billing_type')->label(__('admin.fields.billing_type'))->options(BillingType::class),
                SelectFilter::make('category')->label(__('admin.fields.category'))->options(SubscriberCategory::class),
                Filter::make('in_debt')->label(__('admin.filters.in_debt'))
                    ->query(fn (Builder $query) => $query->whereRaw('(SELECT COALESCE(SUM(amount_minor),0) FROM ledger_entries WHERE ledger_entries.subscriber_id = subscribers.id) > 0')),
            ])
            ->recordActions([
                self::paymentAction(),
                ViewAction::make()->iconButton(),
                EditAction::make()->iconButton(),
            ]);
    }

    public static function paymentAction(): Action
    {
        return Action::make('payment')->label(__('admin.actions.record_payment'))->icon(Heroicon::OutlinedBanknotes)->color('primary')
            ->visible(fn () => auth()->user()->can('create', Payment::class))
            ->schema([
                Radio::make('currency')->label(__('admin.fields.currency'))->options(fn () => collect(Currency::cases())->mapWithKeys(fn ($c) => [$c->value => $c->symbol().' '.$c->label()]))
                    ->default(fn () => Setting::currency()->value)->inline()->live()->afterStateUpdated(fn (Set $set) => $set('confirm_extra', false)),
                TextInput::make('amount')->label(__('admin.fields.amount'))->required()->regex('/^\d+(\.\d{1,2})?$/')->extraInputAttributes(['dir' => 'ltr'])
                    ->live(onBlur: true)->afterStateUpdated(fn (Set $set) => $set('confirm_extra', false)),
                TextInput::make('rate')->label(__('admin.fields.exchange_rate'))->regex('/^\d+(\.\d{1,6})?$/')->default(fn () => Setting::get('usd_rate'))
                    ->live(onBlur: true)->afterStateUpdated(fn (Set $set) => $set('confirm_extra', false))
                    ->visible(fn (Get $get) => $get('currency') !== Setting::currency()->value)->required(fn (Get $get) => $get('currency') !== Setting::currency()->value),
                Select::make('method')->label(__('admin.fields.method'))->options(PaymentMethod::class)->default('cash')->required(),
                TextInput::make('reference')->label(__('admin.fields.reference'))->maxLength(100),
                // Same second look as the collector app: a slipped zero is the costliest mistake.
                Checkbox::make('confirm_extra')->label(__('admin.fields.confirm_extra'))
                    ->visible(fn (Get $get, Subscriber $record) => self::paymentExtra($record, $get) > 0)
                    ->helperText(fn (Get $get, Subscriber $record) => __('admin.messages.payment_extra', [
                        'balance' => Fmt::money(max(0, $record->balance())), 'extra' => Fmt::money(self::paymentExtra($record, $get)),
                    ]))
                    ->accepted()->validationMessages(['accepted' => __('admin.messages.payment_extra_confirm')]),
            ])
            ->action(function (Subscriber $record, array $data) {
                try {
                    $p = app(RecordPayment::class)->handle($record, Money::parse($data['amount']), PaymentMethod::from(self::val($data['method'])), auth()->user(),
                        Currency::from($data['currency']), null, null, $data['reference'] ?? null, null, $data['rate'] ?? null);
                    Notification::make()->success()->title(__('admin.messages.payment_saved', ['receipt' => $p->receipt_no, 'balance' => Fmt::money($record->balance())]))
                        ->actions([Action::make('pdf')->label(__('admin.actions.receipt_pdf'))->url(route('docs.payment', $p), true)])->send();
                } catch (BusinessRuleException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                }
            });
    }

    /** How much of the typed payment (in the base currency) is above what he owes; 0 while the form is incomplete. */
    private static function paymentExtra(Subscriber $record, Get $get): int
    {
        $amount = trim((string) $get('amount'));
        $rate = trim((string) ($get('rate') ?: Setting::get('usd_rate')));
        $currency = $get('currency') instanceof Currency ? $get('currency') : Currency::tryFrom((string) $get('currency'));
        if (! $currency || ! preg_match('/^\d+(\.\d{1,2})?$/', $amount) || ! preg_match('/^\d+(\.\d{1,6})?$/', $rate) || (float) $rate <= 0) {
            return 0;
        }

        return max(0, Money::convert(Money::parse($amount), $currency, Setting::currency(), $rate) - max(0, $record->balance()));
    }

    public static function adjustmentAction(): Action
    {
        return Action::make('adjustment')->label(__('admin.actions.adjustment'))->icon(Heroicon::OutlinedPencilSquare)->color('gray')
            ->visible(fn () => auth()->user()->isAdmin())
            ->schema([
                Select::make('direction')->label(__('admin.fields.direction'))->required()->default('sub')
                    ->options(['add' => __('admin.fields.adjust_add'), 'sub' => __('admin.fields.adjust_sub')]),
                TextInput::make('amount')->label(__('admin.fields.amount'))->required()->regex('/^\d+(\.\d{1,2})?$/')->extraInputAttributes(['dir' => 'ltr']),
                TextInput::make('reason')->label(__('admin.fields.reason'))->required()->maxLength(190),
            ])
            ->action(function (Subscriber $record, array $data) {
                try {
                    app(RecordAdjustment::class)->handle($record, Money::parse($data['amount']) * ($data['direction'] === 'sub' ? -1 : 1), $data['reason'], auth()->user());
                    Notification::make()->success()->title(__('admin.messages.saved'))->send();
                } catch (BusinessRuleException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                }
            });
    }

    public static function whatsappUrl(Subscriber $s): ?string
    {
        if (! $s->phone) {
            return null;
        }
        $last = $s->bills()->latest('id')->first();
        $text = __('muwalledi.whatsapp.statement', [
            'name' => $s->name, 'account' => $s->account_no, 'balance' => Fmt::money($s->balance()),
            'bill' => $last ? $last->number.' — '.Fmt::money($last->amount_minor) : '-', 'business' => Setting::get('business_name'),
        ]);

        return app(MessagingChannel::class)->send($s->phone, $text);
    }

    /** @return list<Action> header actions for the view page */
    public static function headerActions(): array
    {
        return [
            self::paymentAction(),
            Action::make('statement')->label(__('admin.actions.statement_pdf'))->icon(Heroicon::OutlinedDocumentText)->color('gray')
                ->url(fn (Subscriber $record) => route('docs.statement', $record), true),
            Action::make('whatsapp')->label(__('admin.actions.whatsapp'))->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)->color('gray')
                ->visible(fn (Subscriber $record) => filled($record->phone))
                ->url(fn (Subscriber $record) => self::whatsappUrl($record), true),
            Action::make('reading')->label(__('admin.actions.add_reading'))->icon(Heroicon::OutlinedCalculator)->color('gray')
                ->visible(fn (Subscriber $record) => auth()->user()->isAdmin() && $record->billing_type === BillingType::Metered)
                ->schema([
                    TextInput::make('value')->label(__('admin.fields.value'))->required()->numeric()->integer()->minValue(0)->suffix('kWh'),
                    DateTimePicker::make('read_at')->label(__('admin.fields.read_at'))->required()->seconds(false)->default(now())
                        ->timezone(config('muwalledi.display_timezone'))->maxDate(now()->addMinutes(5)),
                    Toggle::make('rollover')->label(__('admin.fields.rollover'))->helperText(__('admin.help.rollover')),
                    TextInput::make('notes')->label(__('admin.fields.notes'))->maxLength(190),
                ])
                ->action(function (Subscriber $record, array $data) {
                    try {
                        $r = app(RecordReading::class)->handle($record, (int) $data['value'], Carbon::parse($data['read_at']), auth()->user(),
                            ReadingSource::Dashboard, rollover: (bool) ($data['rollover'] ?? false), notes: $data['notes'] ?? null);
                        Notification::make()->success()->title(__('admin.messages.reading_saved', ['consumption' => $r->consumption, 'flag' => $r->flag->label()]))->send();
                    } catch (BusinessRuleException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                    }
                }),
            Action::make('replace_meter')->label(__('admin.actions.replace_meter'))->icon(Heroicon::OutlinedArrowPathRoundedSquare)->color('gray')
                ->visible(fn (Subscriber $record) => auth()->user()->isAdmin() && $record->billing_type === BillingType::Metered)
                ->schema([
                    TextInput::make('final')->label(__('admin.fields.final_reading'))->numeric()->integer()->minValue(0),
                    TextInput::make('serial')->label(__('admin.fields.meter_serial'))->required()->maxLength(40)->unique('meters', 'serial'),
                    TextInput::make('start')->label(__('admin.fields.start_reading'))->required()->numeric()->integer()->minValue(0)->default(0),
                    TextInput::make('digits')->label(__('admin.fields.digits'))->required()->numeric()->integer()->minValue(4)->maxValue(9)->default(6),
                ])
                ->action(function (Subscriber $record, array $data) {
                    try {
                        app(ReplaceMeter::class)->handle($record, auth()->user(), $data['serial'], (int) $data['start'],
                            filled($data['final'] ?? null) ? (int) $data['final'] : null, (int) $data['digits']);
                        Notification::make()->success()->title(__('admin.messages.saved'))->send();
                    } catch (BusinessRuleException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                    }
                }),
            Action::make('disconnect')->label(__('admin.actions.request_disconnect'))->icon(Heroicon::OutlinedNoSymbol)->color('danger')
                ->visible(fn (Subscriber $record) => auth()->user()->isAdmin() && $record->status === SubscriberStatus::Active)
                ->schema([TextInput::make('reason')->label(__('admin.fields.reason'))->maxLength(190)])
                ->action(fn (Subscriber $record, array $data) => self::order($record, ServiceOrderType::Disconnect, $data)),
            Action::make('reconnect')->label(__('admin.actions.request_reconnect'))->icon(Heroicon::OutlinedBolt)->color('success')
                ->visible(fn (Subscriber $record) => auth()->user()->isAdmin() && $record->status === SubscriberStatus::Disconnected)
                ->schema([Fmt::moneyInput('fee_minor', __('admin.fields.reconnect_fee'))->default(fn () => number_format(Setting::int('reconnect_fee') / 100, 2, '.', ''))])
                ->action(fn (Subscriber $record, array $data) => self::order($record, ServiceOrderType::Reconnect, $data)),
            self::adjustmentAction(),
            Action::make('login')->label(__('admin.actions.create_login'))->icon(Heroicon::OutlinedDevicePhoneMobile)->color('gray')
                ->visible(fn (Subscriber $record) => auth()->user()->isAdmin() && ! $record->user_id)
                ->schema([
                    TextInput::make('phone')->label(__('admin.fields.phone'))->required()->default(fn (Subscriber $record) => $record->phone)
                        ->regex('/^(05\d{8}|\+[1-9]\d{7,14})$/')->unique('users', 'phone'),
                    TextInput::make('password')->label(__('admin.fields.password'))->required()->minLength(8)->default(fn () => Str::password(10, symbols: false)),
                ])
                ->action(function (Subscriber $record, array $data) {
                    $user = User::query()->create(['name' => $record->name, 'phone' => $data['phone'], 'password' => Hash::make($data['password']), 'locale' => 'ar']);
                    $user->assignRole(Role::Subscriber->value);
                    $record->update(['user_id' => $user->id]);
                    Notification::make()->success()->title(__('admin.messages.login_created', ['phone' => $data['phone'], 'password' => $data['password']]))->persistent()->send();
                }),
            EditAction::make(),
        ];
    }

    private static function order(Subscriber $record, ServiceOrderType $type, array $data): void
    {
        try {
            app(CreateServiceOrder::class)->handle($record, $type, auth()->user(), $data['reason'] ?? null, $data['fee_minor'] ?? null);
            Notification::make()->success()->title(__('admin.messages.order_created'))->send();
        } catch (BusinessRuleException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }
    }

    public static function getRelations(): array
    {
        return [LedgerEntriesRelationManager::class, BillsRelationManager::class, ReadingsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSubscribers::route('/'),
            'create' => CreateSubscriber::route('/create'),
            'view' => ViewSubscriber::route('/{record}'),
            'edit' => EditSubscriber::route('/{record}/edit'),
        ];
    }
}
