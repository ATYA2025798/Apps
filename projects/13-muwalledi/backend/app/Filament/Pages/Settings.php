<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/** Business rules the owner tunes: price cap, disconnect rule, reconnect fee, anomaly sensitivity, currency. */
class Settings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 9;

    /** @var array<string, mixed> */
    public ?array $data = [];

    private const MONEY = ['official_cap_per_kwh', 'disconnect_balance_threshold', 'reconnect_fee'];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('manage-settings');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.settings');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.settings.title');
    }

    public function getTitle(): string
    {
        return __('admin.settings.title');
    }

    public function mount(): void
    {
        $values = Setting::allWithDefaults();
        foreach (self::MONEY as $k) {
            $values[$k] = number_format(((int) $values[$k]) / 100, 2, '.', '');
        }
        $this->form->fill($values);
    }

    public function form(Schema $schema): Schema
    {
        $money = fn (string $key) => TextInput::make($key)->label(__('admin.settings.'.$key))->required()
            ->regex('/^\d+(\.\d{1,2})?$/')->extraInputAttributes(['dir' => 'ltr'])->helperText(__('admin.settings.'.$key.'_help'));

        return $schema->statePath('data')->components([
            Section::make(__('admin.settings.business'))->columns(3)->schema([
                TextInput::make('business_name')->label(__('admin.settings.business_name'))->required()->maxLength(120),
                Select::make('base_currency')->label(__('admin.settings.base_currency'))->options(['ILS' => '₪ ILS', 'USD' => '$ USD'])->required()
                    ->helperText(__('admin.settings.base_currency_help')),
                TextInput::make('usd_rate')->label(__('admin.settings.usd_rate'))->required()->regex('/^\d+(\.\d{1,6})?$/')->extraInputAttributes(['dir' => 'ltr']),
            ]),
            Section::make(__('admin.settings.billing'))->columns(3)->schema([
                $money('official_cap_per_kwh'),
                TextInput::make('due_days')->label(__('admin.settings.due_days'))->required()->numeric()->integer()->minValue(0)->maxValue(60),
            ]),
            Section::make(__('admin.settings.disconnect'))->columns(3)->schema([
                $money('disconnect_balance_threshold'),
                TextInput::make('disconnect_overdue_days')->label(__('admin.settings.disconnect_overdue_days'))->required()->numeric()->integer()->minValue(1)->maxValue(120),
                $money('reconnect_fee'),
            ]),
            Section::make(__('admin.settings.anomaly'))->columns(3)->schema([
                TextInput::make('anomaly_factor')->label(__('admin.settings.anomaly_factor'))->required()->numeric()->integer()->minValue(2)->maxValue(20),
                TextInput::make('anomaly_window')->label(__('admin.settings.anomaly_window'))->required()->numeric()->integer()->minValue(1)->maxValue(12),
            ]),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([Actions::make([Action::make('save')->label(__('admin.actions.save'))->submit('save')])]),
        ]);
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);
        $data = $this->form->getState();
        foreach ($data as $key => $value) {
            if (in_array($key, self::MONEY, true)) {
                $value = Money::parse((string) $value);
            } elseif (in_array($key, ['due_days', 'disconnect_overdue_days', 'anomaly_factor', 'anomaly_window'], true)) {
                $value = (int) $value;
            }
            Setting::set($key, $value);
        }
        Notification::make()->title(__('admin.messages.saved'))->success()->send();
    }
}
