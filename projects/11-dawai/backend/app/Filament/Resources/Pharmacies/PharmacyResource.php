<?php

namespace App\Filament\Resources\Pharmacies;

use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Pharmacies\Pages\ManagePharmacies;
use App\Models\Pharmacy;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Network admin manages all pharmacies; an owner sees and edits only their own profile. */
class PharmacyResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Pharmacy::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    protected static function labelKey(): string
    {
        return 'pharmacy';
    }

    protected static function groupKey(): string
    {
        return 'network';
    }

    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();
        $query = parent::getEloquentQuery()->withCount(['staff', 'batches' => fn (Builder $b) => $b->where('quantity', '>', 0)]);

        return $user?->isAdmin() ? $query : $query->whereKey($user?->pharmacy_id ?? 0);
    }

    public static function form(Schema $schema): Schema
    {
        $admin = (bool) auth()->user()?->isAdmin();

        return $schema->components([
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(150),
            TextInput::make('district')->label(__('admin.fields.district'))->required()->maxLength(80)->disabled(! $admin),
            TextInput::make('address')->label(__('admin.fields.address'))->maxLength(190)->columnSpanFull(),
            TextInput::make('lat')->label(__('admin.fields.lat'))->required()->numeric()->minValue(-90)->maxValue(90)->extraInputAttributes(['dir' => 'ltr'])->disabled(! $admin),
            TextInput::make('lng')->label(__('admin.fields.lng'))->required()->numeric()->minValue(-180)->maxValue(180)->extraInputAttributes(['dir' => 'ltr'])->disabled(! $admin),
            TextInput::make('phone')->label(__('admin.fields.phone'))->tel()->maxLength(20)->extraInputAttributes(['dir' => 'ltr']),
            TextInput::make('working_hours')->label(__('admin.fields.working_hours'))->maxLength(120),
            Toggle::make('night_shift')->label(__('admin.fields.night_shift'))->inline(false),
            Toggle::make('public_listing')->label(__('admin.fields.public_listing'))->helperText(__('admin.fields.public_listing_help'))->default(true)->inline(false),
            Toggle::make('is_active')->label(__('admin.fields.is_active'))->default(true)->inline(false)->visible($admin),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable()->sortable()->weight('bold'),
                TextColumn::make('district')->label(__('admin.fields.district'))->sortable(),
                TextColumn::make('phone')->label(__('admin.fields.phone'))->toggleable(),
                TextColumn::make('working_hours')->label(__('admin.fields.working_hours'))->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('night_shift')->label(__('admin.fields.night_shift'))->state(fn ($record) => $record->night_shift ?: null)->icon(Heroicon::Check)->color('gray'),
                IconColumn::make('public_listing')->label(__('admin.fields.public_listing'))->state(fn ($record) => $record->public_listing ?: null)->icon(Heroicon::Check)->color('gray'),
                IconColumn::make('is_active')->label(__('admin.fields.is_active'))->state(fn ($record) => $record->is_active ?: null)->icon(Heroicon::Check)->color('gray'),
                TextColumn::make('staff_count')->label(__('admin.fields.staff'))->sortable(),
                TextColumn::make('batches_count')->label(__('admin.fields.batches_in_stock'))->sortable(),
            ])
            ->filters([
                SelectFilter::make('district')->label(__('admin.fields.district'))
                    ->options(fn () => Pharmacy::query()->distinct()->orderBy('district')->pluck('district', 'district')->all()),
                TernaryFilter::make('public_listing')->label(__('admin.fields.public_listing')),
                TernaryFilter::make('night_shift')->label(__('admin.fields.night_shift')),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePharmacies::route('/')];
    }
}
