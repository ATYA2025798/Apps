<?php

namespace App\Filament\Pages;

use App\Support\Settings as NabdSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Spec §2/§5: waiting periods per component are editable because standards differ between countries
 * (56–120 days for whole blood), plus the notification batching parameters.
 */
class Settings extends Page implements HasSchemas
{
    use InteractsWithSchemas;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.settings';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.system');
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
        $this->form->fill(NabdSettings::all());
    }

    public function form(Schema $schema): Schema
    {
        $field = function (string $key, string $suffix) {
            [$min, $max] = NabdSettings::BOUNDS[$key];

            return TextInput::make($key)->label(__('admin.settings.'.$key))->numeric()->integer()
                ->minValue($min)->maxValue($max)->required()->suffix(__('admin.units.'.$suffix));
        };

        return $schema->statePath('data')->components([
            Section::make(__('admin.settings.waiting'))->description(__('admin.settings.waiting_help'))->columns(3)->schema([
                $field('waiting_days_whole', 'days'),
                $field('waiting_days_platelets', 'days'),
                $field('waiting_days_plasma', 'days'),
            ]),
            Section::make(__('admin.settings.batching'))->description(__('admin.settings.batching_help'))->columns(3)->schema([
                $field('batch_size', 'donors'),
                $field('batch_interval_minutes', 'minutes'),
                $field('lives_per_donation', 'lives'),
            ]),
        ]);
    }

    /** @return array<Action> */
    protected function getFormActions(): array
    {
        return [Action::make('save')->label(__('admin.actions.save'))->submit('save')];
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);
        NabdSettings::put($this->form->getState());
        Notification::make()->success()->title(__('admin.actions.saved'))->send();
    }
}
