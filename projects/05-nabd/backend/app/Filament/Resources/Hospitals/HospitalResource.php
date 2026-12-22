<?php

namespace App\Filament\Resources\Hospitals;

use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopesToUser;
use App\Filament\Resources\Hospitals\Pages\ManageHospitals;
use App\Models\Hospital;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class HospitalResource extends Resource
{
    use LocalizedResource, ScopesToUser;

    protected static ?string $model = Hospital::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    protected static function labelKey(): string
    {
        return 'hospital';
    }

    protected static function groupKey(): string
    {
        return 'people';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(150),
            Select::make('city')->label(__('admin.fields.city'))->options(fn () => array_combine(array_keys(config('nabd.cities')), array_keys(config('nabd.cities'))))->required(),
            TextInput::make('address')->label(__('admin.fields.address'))->maxLength(255),
            TextInput::make('blood_bank_phone')->label(__('admin.fields.blood_bank_phone'))->tel()->required()->maxLength(20)
                ->regex('/^\+?\d{7,15}$/')->extraInputAttributes(['dir' => 'ltr']),
            TextInput::make('lat')->label(__('admin.fields.lat'))->numeric()->minValue(-90)->maxValue(90),
            TextInput::make('lng')->label(__('admin.fields.lng'))->numeric()->minValue(-180)->maxValue(180),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return static::localizedEmptyState($table)
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable()->sortable()->extraAttributes(['class' => 'ui-name']),
                TextColumn::make('city')->label(__('admin.fields.city'))->sortable(),
                TextColumn::make('blood_bank_phone')->label(__('admin.fields.blood_bank_phone'))->extraAttributes(['dir' => 'ltr']),
                IconColumn::make('verified_at')->label(__('admin.fields.verified'))->boolean()->state(fn (Hospital $h) => $h->isVerified()),
                TextColumn::make('requests_count')->counts('requests')->label(__('admin.resources.request.many')),
                TextColumn::make('staff_count')->counts('staff')->label(__('admin.fields.staff')),
            ])
            ->filters([TernaryFilter::make('verified_at')->label(__('admin.fields.verified'))->nullable()])
            ->recordActions([
                Action::make('verify')->label(__('admin.actions.verify'))->icon(Heroicon::OutlinedCheckBadge)->color('success')
                    ->visible(fn (Hospital $h) => ! $h->isVerified())
                    ->authorize(fn (Hospital $record) => auth()->user()->can('verify', $record))
                    ->requiresConfirmation()->modalDescription(__('admin.help.verify'))
                    ->action(function (Hospital $record) {
                        $record->verify(auth()->user());
                        Notification::make()->success()->title(__('admin.actions.verified'))->send();
                    }),
                Action::make('unverify')->label(__('admin.actions.unverify'))->icon(Heroicon::OutlinedNoSymbol)->color('danger')
                    ->visible(fn (Hospital $h) => $h->isVerified())
                    ->authorize(fn (Hospital $record) => auth()->user()->can('verify', $record))
                    ->requiresConfirmation()
                    ->action(fn (Hospital $record) => $record->unverify()),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageHospitals::route('/')];
    }
}
