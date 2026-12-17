<?php

namespace App\Filament\Resources\Lines;

use App\Enums\Role;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Lines\Pages\ManageLines;
use App\Models\Line;
use App\Models\User;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** Distribution lines / panels. The collector assigned here is the only one who sees these subscribers in the app. */
class LineResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Line::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShare;

    protected static ?int $navigationSort = 2;

    protected static function labelKey(): string
    {
        return 'line';
    }

    protected static function groupKey(): string
    {
        return 'network';
    }

    public static function collectorOptions(): array
    {
        return User::role(Role::Collector->value)->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(120),
            Select::make('power_source_id')->label(__('admin.fields.power_source'))->relationship('powerSource', 'name')->required()->preload(),
            TextInput::make('area')->label(__('admin.fields.area'))->maxLength(120),
            Select::make('collector_id')->label(__('admin.fields.collector'))->options(fn () => self::collectorOptions())->searchable(),
            TextInput::make('route_order')->label(__('admin.fields.route_order'))->numeric()->minValue(0)->default(0)
                ->helperText(__('admin.help.route_order')),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('route_order')
            ->modifyQueryUsing(fn ($query) => $query->with(['powerSource', 'collector'])->withCount('subscribers'))
            ->columns([
                TextColumn::make('route_order')->label('#')->sortable(),
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable(),
                TextColumn::make('powerSource.name')->label(__('admin.fields.power_source')),
                TextColumn::make('area')->label(__('admin.fields.area'))->placeholder('-'),
                TextColumn::make('collector.name')->label(__('admin.fields.collector'))->placeholder(__('admin.placeholders.unassigned'))->badge()->color('warning'),
                TextColumn::make('subscribers_count')->label(__('admin.resources.subscriber.many'))->sortable(),
            ])
            ->filters([
                SelectFilter::make('power_source_id')->label(__('admin.fields.power_source'))->relationship('powerSource', 'name'),
                SelectFilter::make('collector_id')->label(__('admin.fields.collector'))->options(fn () => self::collectorOptions()),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageLines::route('/')];
    }
}
