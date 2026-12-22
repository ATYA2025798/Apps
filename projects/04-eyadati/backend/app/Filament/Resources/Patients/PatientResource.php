<?php

namespace App\Filament\Resources\Patients;

use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopesToUser;
use App\Filament\Resources\Patients\Pages\ManagePatients;
use App\Models\Patient;
use App\Support\Phone;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Contact data only (name, phone, optional birth year) — no medical records by design. */
class PatientResource extends Resource
{
    use LocalizedResource, ScopesToUser;

    protected static ?string $model = Patient::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    protected static function labelKey(): string
    {
        return 'patient';
    }

    protected static function groupKey(): string
    {
        return 'people';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(120),
            TextInput::make('phone')->label(__('admin.fields.phone'))->tel()->required()->regex(Phone::ANY_REGEX)
                ->unique(ignoreRecord: true, modifyRuleUsing: fn ($rule) => $rule->where('clinic_id', auth()->user()->clinic_id))
                ->extraInputAttributes(['dir' => 'ltr']),
            TextInput::make('birth_year')->label(__('admin.fields.birth_year'))->numeric()->minValue(1900)->maxValue((int) date('Y')),
        ])->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable()->sortable()->extraAttributes(['class' => 'ui-name']),
                TextColumn::make('phone')->label(__('admin.fields.phone'))->searchable(),
                TextColumn::make('birth_year')->label(__('admin.fields.birth_year'))->sortable()->toggleable(),
                TextColumn::make('appointments_count')->counts('appointments')->label(__('admin.fields.appointments_count'))->sortable(),
                TextColumn::make('appointments_max_date')->max('appointments', 'date')->label(__('admin.fields.last_visit'))->date('Y-m-d')->sortable(),
                IconColumn::make('user_id')->label(__('admin.fields.uses_app'))->boolean()->falseIcon(Heroicon::OutlinedMinus)->falseColor('gray')->state(fn (Patient $p) => $p->user_id !== null)->toggleable(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePatients::route('/')];
    }
}
