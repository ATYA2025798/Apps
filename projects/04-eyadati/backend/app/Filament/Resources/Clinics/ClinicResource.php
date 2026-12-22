<?php

namespace App\Filament\Resources\Clinics;

use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Clinics\Pages\ManageClinics;
use App\Models\Clinic;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/** The admin's own clinic: contact data, queue rules (N, grace, no-show), public links. */
class ClinicResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Clinic::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 9;

    protected static function labelKey(): string
    {
        return 'clinic';
    }

    protected static function groupKey(): string
    {
        return 'clinic';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereKey(auth()->user()?->clinic_id ?? 0);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('admin.sections.basic'))->columns(2)->columnSpanFull()->schema([
                TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(255),
                TextInput::make('phone')->label(__('admin.fields.phone'))->tel()->maxLength(20)->extraInputAttributes(['dir' => 'ltr']),
                TextInput::make('address')->label(__('admin.fields.address'))->maxLength(255),
                TextInput::make('working_hours')->label(__('admin.fields.working_hours'))->maxLength(255),
            ]),
            Section::make(__('admin.sections.queue_rules'))->columns(2)->columnSpanFull()->schema([
                TextInput::make('walk_in_every')->label(__('admin.fields.walk_in_every'))->numeric()->minValue(1)->maxValue(10)->required(),
                TextInput::make('avg_visit_minutes')->label(__('admin.fields.avg_visit_minutes'))->helperText(__('admin.fields.avg_visit_help'))->numeric()->minValue(1)->maxValue(120)->required(),
                TextInput::make('late_grace_minutes')->label(__('admin.fields.late_grace_minutes'))->helperText(__('admin.fields.late_grace_help'))->numeric()->minValue(0)->maxValue(120)->required(),
                TextInput::make('no_show_minutes')->label(__('admin.fields.no_show_minutes'))->numeric()->minValue(1)->maxValue(60)->required(),
                TextInput::make('booking_days_ahead')->label(__('admin.fields.booking_days_ahead'))->numeric()->minValue(1)->maxValue(90)->required(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->paginated(false)
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->description(fn (Clinic $c) => $c->address)->extraAttributes(['class' => 'ui-name']),
                TextColumn::make('walk_in_every')->label(__('admin.fields.walk_in_every'))->wrapHeader(),
                TextColumn::make('late_grace_minutes')->label(__('admin.fields.late_grace_minutes'))->wrapHeader(),
                TextColumn::make('no_show_minutes')->label(__('admin.fields.no_show_minutes'))->wrapHeader(),
                TextColumn::make('booking_url')->label(__('admin.fields.booking_url'))->state(fn (Clinic $c) => $c->bookingUrl())
                    ->formatStateUsing(fn (string $state) => Str::after($state, '://'))->url(fn (Clinic $c) => $c->bookingUrl(), true)->copyable(),
            ])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([
                    Action::make('display')->label(__('admin.actions.open_display'))->icon(Heroicon::OutlinedTv)
                        ->url(fn (Clinic $c) => $c->displayUrl(), true),
                    Action::make('regenerate')->label(__('admin.actions.regenerate_key'))->icon(Heroicon::OutlinedKey)->color('gray')
                        ->requiresConfirmation()
                        ->authorize(fn (Clinic $record) => auth()->user()->can('update', $record))
                        ->action(function (Clinic $record) {
                            $record->update(['display_key' => Str::random(32)]);
                            Notification::make()->success()->title(__('admin.actions.saved'))->send();
                        }),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageClinics::route('/')];
    }
}
