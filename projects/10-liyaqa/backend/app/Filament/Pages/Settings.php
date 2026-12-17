<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/** Spec §5 "Settings": gym identity (receipts, cards, WhatsApp text), exchange rates, reminder and refund windows. */
class Settings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 4;

    /** @var array<string, mixed> */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.settings');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.settings_page');
    }

    public function getTitle(): string
    {
        return __('admin.settings_page');
    }

    public function mount(): void
    {
        $this->form->fill(collect(array_keys(Setting::DEFAULTS))->mapWithKeys(fn ($k) => [$k => Setting::get($k)])->all());
    }

    public function form(Schema $schema): Schema
    {
        $rate = '/^\d+(\.\d{1,6})?$/';

        return $schema->statePath('data')->columns(2)->components([
            TextInput::make('gym_name')->label(__('admin.fields.gym_name'))->required()->maxLength(120),
            TextInput::make('gym_phone')->label(__('admin.fields.gym_phone'))->required()->maxLength(20)->extraInputAttributes(['dir' => 'ltr']),
            TextInput::make('gym_address')->label(__('admin.fields.gym_address'))->maxLength(200)->columnSpanFull(),
            TextInput::make('usd_to_ils')->label(__('admin.fields.usd_to_ils'))->required()->regex($rate)->extraInputAttributes(['dir' => 'ltr']),
            TextInput::make('jod_to_ils')->label(__('admin.fields.jod_to_ils'))->required()->regex($rate)->extraInputAttributes(['dir' => 'ltr']),
            TextInput::make('reminder_days')->label(__('admin.fields.reminder_days'))->required()->numeric()->integer()->minValue(1)->maxValue(14),
            TextInput::make('cancel_refund_hours')->label(__('admin.fields.cancel_refund_hours'))->required()->numeric()->integer()->minValue(0)->maxValue(48),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([Action::make('save')->label(__('admin.actions.save'))->submit('save')]),
                ]),
        ]);
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);
        foreach ($this->form->getState() as $key => $value) {
            Setting::put($key, (string) $value);
        }
        Notification::make()->title(__('admin.messages.saved'))->success()->send();
    }
}
