<?php

namespace App\Filament\Pages;

use App\Actions\Intake\CreateTicket;
use App\Actions\Tickets\FindActiveWarranty;
use App\Enums\CheckResult;
use App\Enums\DeviceType;
use App\Enums\LockType;
use App\Enums\TicketPriority;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\Tickets\TicketResource;
use App\Filament\Support\MoneyInput;
use App\Models\Customer;
use App\Models\Device;
use App\Models\User;
use App\Support\Clock;
use App\Support\Phone;
use BackedEnum;
use Database\Support\DeviceCatalog;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Forms\Components\ViewField;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;

/**
 * Spec §5 "Intake Wizard": customer → device → inspection (buttons) → photos → signature → 80 mm receipt with QR.
 *
 * @property-read Schema $form
 */
class IntakeWizard extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.intake-wizard';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.workshop');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.wizard.title');
    }

    public function getTitle(): string
    {
        return __('admin.wizard.title');
    }

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isFrontDesk();
    }

    public function mount(): void
    {
        $this->form->fill([
            'type' => DeviceType::Phone->value,
            'intake_check' => CheckResult::blankInspection(),
            'lock_type' => LockType::None->value,
            'priority' => TicketPriority::Normal->value,
            // the picker shows Gaza time but its state is in the app timezone (UTC)
            'due_at' => Clock::now()->addHours((int) config('siyanati.default_due_hours'))->utc()->format('Y-m-d H:i:s'),
            'deposit' => null,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Wizard::make([
                Step::make(__('admin.wizard.customer'))->icon(Heroicon::OutlinedUser)->description(__('admin.wizard.customer_hint'))->schema([
                    Select::make('customer_id')->label(__('admin.fields.existing_customer'))->searchable()->live()
                        ->getSearchResultsUsing(fn (string $search) => Customer::query()
                            ->where(fn ($q) => $q->where('phone', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"))
                            ->limit(20)->get()->mapWithKeys(fn (Customer $c) => [$c->id => $c->name.'، '.$c->phone])->all())
                        ->getOptionLabelUsing(fn ($value) => ($c = Customer::query()->find($value)) ? $c->name.'، '.$c->phone : null)
                        ->afterStateUpdated(fn (Set $set) => $set('device_id', null)),
                    Grid::make(2)->visible(fn (Get $get) => blank($get('customer_id')))->schema([
                        TextInput::make('customer_phone')->label(__('admin.fields.customer_phone'))->tel()->regex(Phone::ANY_REGEX)
                            ->required(fn (Get $get) => blank($get('customer_id')))->extraInputAttributes(['dir' => 'ltr'])
                            ->live(onBlur: true)->afterStateUpdated(function (Set $set, ?string $state) {
                                if ($state && ($c = Customer::query()->where('phone', $state)->first())) {
                                    $set('customer_id', $c->id);
                                }
                            }),
                        TextInput::make('customer_name')->label(__('admin.fields.customer_name'))->maxLength(120)
                            ->required(fn (Get $get) => blank($get('customer_id'))),
                    ]),
                ]),
                Step::make(__('admin.wizard.device'))->icon(Heroicon::OutlinedDevicePhoneMobile)->schema([
                    Select::make('device_id')->label(__('admin.fields.existing_device'))->live()
                        ->visible(fn (Get $get) => filled($get('customer_id')))
                        ->options(fn (Get $get) => Device::query()->where('customer_id', $get('customer_id'))->get()
                            ->mapWithKeys(fn (Device $record) => [$record->id => $record->title().($record->imei ? '، '.$record->imei : '')])->all()),
                    Grid::make(3)->visible(fn (Get $get) => blank($get('device_id')))->schema([
                        Select::make('type')->label(__('admin.fields.type'))->options(DeviceType::class)->required(fn (Get $get) => blank($get('device_id'))),
                        TextInput::make('brand')->label(__('admin.fields.brand'))->maxLength(60)->datalist(array_keys(DeviceCatalog::MODELS + DeviceCatalog::LAPTOPS))
                            ->required(fn (Get $get) => blank($get('device_id'))),
                        TextInput::make('model')->label(__('admin.fields.model'))->maxLength(80)->required(fn (Get $get) => blank($get('device_id'))),
                        TextInput::make('imei')->label(__('admin.fields.imei'))->maxLength(20)->regex('/^[\d\s\-\/]{14,20}$/')->extraInputAttributes(['dir' => 'ltr', 'inputmode' => 'numeric'])->live(onBlur: true),
                        TextInput::make('serial')->label(__('admin.fields.serial'))->maxLength(60)->extraInputAttributes(['dir' => 'ltr'])->live(onBlur: true),
                        TextInput::make('color')->label(__('admin.fields.color'))->maxLength(40)->datalist(DeviceCatalog::COLORS),
                    ]),
                    TextEntry::make('warranty_hint')->hiddenLabel()->color('success')->icon(Heroicon::OutlinedShieldCheck)->weight('bold')
                        ->state(fn (Get $get) => $this->warrantyHint($get))->visible(fn (Get $get) => $this->warrantyHint($get) !== null),
                    Textarea::make('problem')->label(__('admin.fields.problem'))->required()->maxLength(2000)->rows(3),
                ]),
                Step::make(__('admin.wizard.inspection'))->icon(Heroicon::OutlinedClipboardDocumentCheck)->schema([
                    Grid::make(['default' => 1, 'md' => 2])->schema(array_map(fn (string $item) => ToggleButtons::make('intake_check.'.$item)
                        ->label(__('enums.check_item.'.$item))->options(CheckResult::class)->inline()->required(), CheckResult::ITEMS)),
                    TagsInput::make('accessories')->label(__('admin.fields.accessories'))->suggestions(DeviceCatalog::ACCESSORIES),
                    Grid::make(2)->schema([
                        Select::make('lock_type')->label(__('admin.fields.lock_type'))->options(LockType::class)->required()->live(),
                        TextInput::make('lock_code')->label(__('admin.fields.lock_code'))->password()->revealable()->maxLength(64)
                            ->helperText(__('admin.wizard.lock_hint'))->extraInputAttributes(['dir' => 'ltr', 'autocomplete' => 'off'])
                            ->visible(fn (Get $get) => self::hasLock($get('lock_type')))
                            ->required(fn (Get $get) => self::hasLock($get('lock_type'))),
                    ]),
                    Textarea::make('intake_notes')->label(__('admin.fields.intake_notes'))->maxLength(1000)->rows(2),
                ]),
                Step::make(__('admin.wizard.photos'))->icon(Heroicon::OutlinedCamera)->schema([
                    Grid::make(['default' => 2, 'md' => 4])->schema(array_map(fn (string $side) => FileUpload::make('photo_'.$side)
                        ->label(__('admin.wizard.'.$side))->image()->maxSize(8192)->disk('local')->directory('tickets/intake')->visibility('private')
                        ->extraInputAttributes(['capture' => 'environment']), ['front', 'back', 'left', 'right'])),
                ]),
                Step::make(__('admin.wizard.signature'))->icon(Heroicon::OutlinedPencilSquare)->schema([
                    Grid::make(3)->schema([
                        Select::make('technician_id')->label(__('admin.fields.technician'))
                            ->options(fn () => User::query()->technicians()->orderBy('name')->pluck('name', 'id')),
                        Select::make('priority')->label(__('admin.fields.priority'))->options(TicketPriority::class)->required(),
                        DateTimePicker::make('due_at')->label(__('admin.fields.due_at'))->seconds(false)->timezone(Clock::TZ)->required(),
                        MoneyInput::make('estimate'),
                        MoneyInput::make('deposit'),
                    ]),
                    ViewField::make('signature')->label(__('admin.fields.signature'))->view('filament.forms.signature-pad'),
                ]),
            ])->submitAction(new HtmlString(Blade::render(
                '<x-filament::button type="submit" size="lg" icon="heroicon-o-printer">{{ __(\'admin.wizard.submit\') }}</x-filament::button>'
            )))->skippable(false),
        ]);
    }

    /** The enum select hands back a LockType instance (not its string), so compare enums — "بلا قفل" needs no code. */
    public static function hasLock(mixed $type): bool
    {
        $type = $type instanceof LockType ? $type : LockType::tryFrom((string) $type);

        return $type !== null && $type !== LockType::None;
    }

    private function warrantyHint(Get $get): ?string
    {
        $imei = $get('imei');
        $serial = $get('serial');
        if ($get('device_id') && ($d = Device::query()->find($get('device_id')))) {
            [$imei, $serial] = [$d->imei, $d->serial];
        }
        $w = app(FindActiveWarranty::class)->handle($imei, $serial, filled($get('device_id')) ? (int) $get('device_id') : null);

        return $w ? __('admin.wizard.warranty_alert', ['number' => $w->ticket?->number, 'date' => Clock::show($w->ends_at, 'Y-m-d')]) : null;
    }

    public function create(): void
    {
        // enum-backed selects hand back enum instances; the action takes plain values
        $data = array_map(fn ($v) => $v instanceof BackedEnum ? $v->value : (is_array($v) ? array_map(fn ($x) => $x instanceof BackedEnum ? $x->value : $x, $v) : $v), $this->form->getState());
        $data['photos'] = array_values(array_filter(array_map(fn ($side) => $data['photo_'.$side] ?? null, ['front', 'back', 'left', 'right'])));
        foreach (['front', 'back', 'left', 'right'] as $side) {
            unset($data['photo_'.$side]);
        }

        try {
            $ticket = app(CreateTicket::class)->handle($data, auth()->user());
        } catch (BusinessRuleException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();

            return;
        }

        Notification::make()->success()->title(__('admin.wizard.saved', ['number' => $ticket->number]))->persistent()
            ->actions([Action::make('print')->label(__('admin.actions.receipt'))->button()->url(route('receipt', ['ticket' => $ticket, 'print' => 1]), true)])
            ->send();
        $this->redirect(TicketResource::getUrl('view', ['record' => $ticket]));
    }
}
