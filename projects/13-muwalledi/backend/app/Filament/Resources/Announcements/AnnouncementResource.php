<?php

namespace App\Filament\Resources\Announcements;

use App\Enums\AnnouncementType;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Announcements\Pages\ManageAnnouncements;
use App\Filament\Support\Fmt;
use App\Models\Announcement;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Planned outages and faults, targeted at lines (none = all). Subscribers see them in the app. */
class AnnouncementResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Announcement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static ?int $navigationSort = 5;

    protected static function labelKey(): string
    {
        return 'announcement';
    }

    protected static function groupKey(): string
    {
        return 'network';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->label(__('admin.fields.title'))->required()->maxLength(120),
            Select::make('type')->label(__('admin.fields.type'))->options(AnnouncementType::class)->required()->default('planned_outage'),
            Textarea::make('body')->label(__('admin.fields.body'))->required()->rows(3)->maxLength(1000)->columnSpanFull(),
            DateTimePicker::make('starts_at')->label(__('admin.fields.starts_at'))->seconds(false)->required()->timezone(config('muwalledi.display_timezone')),
            DateTimePicker::make('ends_at')->label(__('admin.fields.ends_at'))->seconds(false)->after('starts_at')->timezone(config('muwalledi.display_timezone')),
            Select::make('lines')->label(__('admin.fields.target_lines'))->relationship('lines', 'name')->multiple()->preload()
                ->placeholder(__('admin.placeholders.all_lines'))->helperText(__('admin.help.target_lines'))->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('starts_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with('lines'))
            ->columns([
                TextColumn::make('title')->label(__('admin.fields.title'))->searchable()->description(fn (Announcement $r) => str($r->body)->limit(70)),
                TextColumn::make('type')->label(__('admin.fields.type'))->badge(),
                TextColumn::make('starts_at')->label(__('admin.fields.starts_at'))->formatStateUsing(fn (Announcement $record) => Fmt::local($record->starts_at))->sortable(),
                TextColumn::make('ends_at')->label(__('admin.fields.ends_at'))->formatStateUsing(fn (Announcement $record) => Fmt::local($record->ends_at))->placeholder('-'),
                TextColumn::make('lines.name')->label(__('admin.fields.target_lines'))->badge()->placeholder(__('admin.placeholders.all_lines')),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageAnnouncements::route('/')];
    }
}
