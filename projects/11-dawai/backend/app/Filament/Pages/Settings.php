<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Support\Settings as NetworkSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/** Admin: network settings. Owner: their pharmacy profile (hours, night shift, public listing). */
class Settings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 9;

    /** @var array<string, mixed> */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $u = auth()->user();

        return (bool) ($u?->isAdmin() || ($u?->isOwner() && $u->pharmacy_id));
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
        $u = auth()->user();
        if ($u->isAdmin()) {
            $this->form->fill(['network_name' => NetworkSettings::networkName(), 'default_radius_km' => NetworkSettings::defaultRadiusKm(),
                'invoice_footer' => NetworkSettings::invoiceFooter()]);
        } else {
            $p = $u->pharmacy;
            $this->form->fill(['name' => $p->name, 'phone' => $p->phone, 'address' => $p->address, 'working_hours' => $p->working_hours,
                'night_shift' => $p->night_shift, 'public_listing' => $p->public_listing]);
        }
    }

    public function form(Schema $schema): Schema
    {
        if (auth()->user()->isAdmin()) {
            return $schema->statePath('data')->components([
                Section::make(__('admin.sections.network'))->columns(3)->schema([
                    TextInput::make('network_name')->label(__('admin.fields.network_name'))->required()->maxLength(120),
                    TextInput::make('default_radius_km')->label(__('admin.fields.default_radius'))->required()->integer()->minValue(1)->maxValue((int) config('dawai.max_radius_km'))->suffix(__('admin.fields.km')),
                    TextInput::make('invoice_footer')->label(__('admin.fields.invoice_footer'))->maxLength(190),
                ]),
            ]);
        }

        return $schema->statePath('data')->components([
            Section::make(__('admin.sections.my_pharmacy'))->columns(2)->schema([
                TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(150),
                TextInput::make('phone')->label(__('admin.fields.phone'))->maxLength(20)->extraInputAttributes(['dir' => 'ltr']),
                TextInput::make('address')->label(__('admin.fields.address'))->maxLength(190),
                TextInput::make('working_hours')->label(__('admin.fields.working_hours'))->maxLength(120),
                Toggle::make('night_shift')->label(__('admin.fields.night_shift')),
                Toggle::make('public_listing')->label(__('admin.fields.public_listing'))->helperText(__('admin.fields.public_listing_help')),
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
        $u = auth()->user();
        if ($u->isAdmin()) {
            foreach (['network_name', 'default_radius_km', 'invoice_footer'] as $k) {
                Setting::put($k, $data[$k] ?? null);
            }
        } else {
            $u->pharmacy->update($data);
        }
        Notification::make()->title(__('admin.messages.saved'))->success()->send();
    }
}
