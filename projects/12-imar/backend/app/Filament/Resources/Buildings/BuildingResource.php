<?php

namespace App\Filament\Resources\Buildings;

use App\Enums\BuildingType;
use App\Enums\DamageLevel;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopesToUser;
use App\Filament\Resources\Buildings\Pages\ListBuildings;
use App\Filament\Resources\Buildings\Pages\ViewBuilding;
use App\Filament\Resources\Buildings\RelationManagers\UnitsRelationManager;
use App\Models\Area;
use App\Models\Building;
use App\Support\Clock;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BuildingResource extends Resource
{
    use LocalizedResource, ScopesToUser;

    protected static ?string $model = Building::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice;

    protected static ?int $navigationSort = 20;

    protected static ?string $recordTitleAttribute = 'code';

    protected static function labelKey(): string
    {
        return 'building';
    }

    protected static function groupKey(): string
    {
        return 'field';
    }

    public static function canCreate(): bool
    {
        return false; // buildings are added in the field with GPS
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('landmark')->label(__('admin.fields.landmark'))->maxLength(255)->columnSpanFull(),
            TextInput::make('lat')->label(__('admin.fields.lat'))->numeric()->required()->minValue(-90)->maxValue(90),
            TextInput::make('lng')->label(__('admin.fields.lng'))->numeric()->required()->minValue(-180)->maxValue(180),
            TextInput::make('floors_count')->label(__('admin.fields.floors_count'))->integer()->minValue(1)->maxValue(60)->required(),
            Select::make('type')->label(__('admin.fields.building_type'))->options(BuildingType::class)->required(),
            Select::make('structural_damage')->label(__('admin.fields.structural_damage'))->options(DamageLevel::class),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('area')->withCount('units'))
            ->columns([
                TextColumn::make('code')->label(__('admin.fields.code'))->searchable()->sortable()->weight('bold'),
                TextColumn::make('area.name')->label(__('admin.fields.area'))->description(fn (Building $b) => $b->area?->governorate),
                TextColumn::make('landmark')->label(__('admin.fields.landmark'))->searchable()->limit(40)->placeholder('-'),
                TextColumn::make('floors_count')->label(__('admin.fields.floors_count'))->sortable(),
                TextColumn::make('units_count')->label(__('admin.fields.units_count'))->sortable(),
                TextColumn::make('structural_damage')->label(__('admin.fields.structural_damage'))->badge()->placeholder('-'),
                TextColumn::make('created_at')->label(__('admin.fields.created_at'))->dateTime('Y-m-d', Clock::TZ)->sortable()->toggleable(),
            ])
            ->filters([
                SelectFilter::make('area_id')->label(__('admin.fields.area'))
                    ->options(fn () => Area::query()->visibleTo(auth()->user())->orderBy('code')->get()->mapWithKeys(fn (Area $a) => [$a->id => $a->label()])),
                SelectFilter::make('structural_damage')->label(__('admin.fields.structural_damage'))->options(DamageLevel::class),
                SelectFilter::make('type')->label(__('admin.fields.building_type'))->options(BuildingType::class),
            ])
            ->recordActions([ViewAction::make(), EditAction::make()]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('admin.sections.building'))->columnSpanFull()->columns(3)->schema([
                TextEntry::make('code')->label(__('admin.fields.code'))->weight('bold')->copyable(),
                TextEntry::make('area.name')->label(__('admin.fields.area'))->formatStateUsing(fn ($state, Building $b) => $b->area->label()),
                TextEntry::make('type')->label(__('admin.fields.building_type'))->badge(),
                TextEntry::make('landmark')->label(__('admin.fields.landmark'))->placeholder('-'),
                TextEntry::make('floors_count')->label(__('admin.fields.floors_count')),
                TextEntry::make('structural_damage')->label(__('admin.fields.structural_damage'))->badge()->placeholder('-'),
                TextEntry::make('location')->label(__('admin.fields.location'))
                    ->state(fn (Building $b) => number_format($b->lat, 6).', '.number_format($b->lng, 6))
                    ->url(fn (Building $b) => 'https://www.openstreetmap.org/?mlat='.$b->lat.'&mlon='.$b->lng.'#map=19/'.$b->lat.'/'.$b->lng, true)
                    ->extraAttributes(['dir' => 'ltr']),
                TextEntry::make('creator.name')->label(__('admin.fields.created_by'))->placeholder('-'),
                TextEntry::make('created_at')->label(__('admin.fields.created_at'))->dateTime('Y-m-d H:i', Clock::TZ),
            ]),
        ]);
    }

    public static function getRelations(): array
    {
        return [UnitsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBuildings::route('/'),
            'view' => ViewBuilding::route('/{record}'),
        ];
    }
}
