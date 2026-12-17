<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/** Shop profile + the owner PIN cashiers type to approve credit over a customer's limit. */
class ShopSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static ?int $navigationSort = 9;

    /** @var array<string, mixed> */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isOwner();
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
        $shop = auth()->user()->shop;
        $this->form->fill(['name' => $shop->name, 'phone' => $shop->phone, 'address' => $shop->address, 'pin' => null]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make(__('admin.sections.shop'))->columns(3)->schema([
                TextInput::make('name')->label(__('admin.fields.shop_name'))->required()->maxLength(120),
                TextInput::make('phone')->label(__('admin.fields.phone'))->maxLength(20)->extraInputAttributes(['dir' => 'ltr']),
                TextInput::make('address')->label(__('admin.fields.address'))->maxLength(190),
            ]),
            Section::make(__('admin.sections.owner_pin'))->description(__('admin.sections.owner_pin_desc'))->schema([
                TextInput::make('pin')->label(__('admin.fields.new_pin'))->password()->revealable()
                    ->regex('/^\d{4,8}$/')->helperText(__('admin.fields.new_pin_help'))->extraInputAttributes(['dir' => 'ltr', 'inputmode' => 'numeric']),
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
        $shop = auth()->user()->shop;
        $shop->update(['name' => $data['name'], 'phone' => $data['phone'] ?? null, 'address' => $data['address'] ?? null]);
        if (filled($data['pin'] ?? null)) {
            $shop->setOwnerPin($data['pin']);
            $this->data['pin'] = null;
        }
        Notification::make()->title(__('admin.messages.saved'))->success()->send();
    }
}
