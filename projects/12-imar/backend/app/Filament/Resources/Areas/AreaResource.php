<?php

namespace App\Filament\Resources\Areas;

use App\Enums\Role;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopesToUser;
use App\Filament\Resources\Areas\Pages\ManageAreas;
use App\Models\Area;
use App\Models\User;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AreaResource extends Resource
{
    use LocalizedResource, ScopesToUser;

    protected static ?string $model = Area::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'name';

    protected static function labelKey(): string
    {
        return 'area';
    }

    protected static function groupKey(): string
    {
        return 'setup';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('governorate')->label(__('admin.fields.governorate'))->required()->maxLength(100),
            TextInput::make('name')->label(__('admin.fields.neighbourhood'))->required()->maxLength(100),
            TextInput::make('code')->label(__('admin.fields.code'))->required()->maxLength(20)->unique(ignoreRecord: true)
                ->regex('/^[A-Z0-9]+$/')->helperText(__('admin.help.area_code'))->extraInputAttributes(['dir' => 'ltr']),
            TextInput::make('center_lat')->label(__('admin.fields.center_lat'))->numeric()->minValue(-90)->maxValue(90),
            TextInput::make('center_lng')->label(__('admin.fields.center_lng'))->numeric()->minValue(-180)->maxValue(180),
            Textarea::make('polygon')->label(__('admin.fields.polygon'))->rows(3)->columnSpanFull()
                ->helperText(__('admin.help.polygon'))->extraInputAttributes(['dir' => 'ltr'])
                ->formatStateUsing(fn ($state) => $state ? json_encode($state) : null)
                ->dehydrateStateUsing(fn (?string $state) => static::parsePolygon($state))
                ->rule(fn () => function (string $attribute, $value, \Closure $fail) {
                    if (filled($value) && static::parsePolygon($value) === null) {
                        $fail(__('admin.help.polygon_invalid'));
                    }
                }),
            Select::make('users')->label(__('admin.fields.assigned_staff'))->relationship('users', 'name',
                fn (Builder $query) => $query->role([Role::Engineer->value, Role::Reviewer->value]))
                ->multiple()->preload()->searchable()->columnSpanFull()
                ->getOptionLabelFromRecordUsing(fn (User $u) => $u->name.' ('.Role::tryFrom((string) $u->getRoleNames()->first())?->label().')'),
        ])->columns(3);
    }

    /** @return list<array{0: float, 1: float}>|null */
    public static function parsePolygon(?string $json): ?array
    {
        if (blank($json)) {
            return null;
        }
        $p = json_decode($json, true);
        if (! is_array($p) || count($p) < 3) {
            return null;
        }
        foreach ($p as $pt) {
            if (! is_array($pt) || count($pt) !== 2 || ! is_numeric($pt[0]) || ! is_numeric($pt[1])) {
                return null;
            }
        }

        return array_map(fn ($pt) => [(float) $pt[0], (float) $pt[1]], array_values($p));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount('buildings')->with('users.roles'))
            ->columns([
                TextColumn::make('code')->label(__('admin.fields.code'))->searchable()->sortable()->weight('bold'),
                TextColumn::make('governorate')->label(__('admin.fields.governorate'))->searchable()->sortable(),
                TextColumn::make('name')->label(__('admin.fields.neighbourhood'))->searchable(),
                TextColumn::make('buildings_count')->label(__('admin.fields.buildings_count'))->sortable(),
                TextColumn::make('engineers')->label(__('admin.fields.engineers'))->listWithLineBreaks()->limitList(2)
                    ->state(fn (Area $a) => $a->users->filter(fn (User $u) => $u->hasRole(Role::Engineer->value))->pluck('name')->all()),
                TextColumn::make('reviewers')->label(__('admin.fields.reviewers'))->listWithLineBreaks()->limitList(2)
                    ->state(fn (Area $a) => $a->users->filter(fn (User $u) => $u->hasRole(Role::Reviewer->value))->pluck('name')->all()),
            ])
            ->filters([
                SelectFilter::make('governorate')->label(__('admin.fields.governorate'))
                    ->options(fn () => Area::query()->distinct()->orderBy('governorate')->pluck('governorate', 'governorate')),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageAreas::route('/')];
    }
}
