<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class Settings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 3;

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
        return $schema->statePath('data')->components([Section::make()->columns(2)->schema([
            TextInput::make('org_name')->label(__('admin.fields.org_name'))->required()->maxLength(120),
            TextInput::make('org_phone')->label(__('admin.fields.org_phone'))->required()->maxLength(20)->extraInputAttributes(['dir' => 'ltr']),
            TextInput::make('share_link_ttl_days')->label(__('admin.fields.share_link_ttl_days'))->numeric()->integer()->minValue(0)->maxValue(3650)->required(),
            TextInput::make('video_max_seconds')->label(__('admin.fields.video_max_seconds'))->numeric()->integer()->minValue(30)->maxValue(600)->required(),
            Textarea::make('whatsapp_template')->label(__('admin.fields.whatsapp_template'))->rows(5)->required()
                ->helperText(__('admin.fields.whatsapp_template_help'))->columnSpanFull(),
        ])]);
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
