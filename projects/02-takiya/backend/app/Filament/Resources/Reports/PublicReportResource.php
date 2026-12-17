<?php

namespace App\Filament\Resources\Reports;

use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Reports\Pages\ManageReports;
use App\Models\PublicReport;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PublicReportResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = PublicReport::class;

    protected static ?string $slug = 'public-reports';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartBar;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'title';

    protected static function labelKey(): string
    {
        return 'report';
    }

    protected static function groupKey(): string
    {
        return 'donors';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->label(__('admin.fields.title'))->required()->maxLength(255)->columnSpanFull(),
            DatePicker::make('period_from')->label(__('admin.fields.period_from'))->required(),
            DatePicker::make('period_to')->label(__('admin.fields.period_to'))->required()->afterOrEqual('period_from'),
            Select::make('donor_id')->label(__('admin.fields.for_donor'))->relationship('donor', 'name')->searchable()->preload()
                ->helperText(__('admin.fields.for_donor_help')),
            Toggle::make('is_published')->label(__('admin.fields.is_published'))->helperText(__('admin.fields.is_published_help')),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('period_to', 'desc')
            ->columns([
                TextColumn::make('title')->label(__('admin.fields.title'))->searchable(),
                TextColumn::make('period_from')->label(__('admin.fields.period_from'))->date('Y-m-d'),
                TextColumn::make('period_to')->label(__('admin.fields.period_to'))->date('Y-m-d'),
                TextColumn::make('donor.name')->label(__('admin.fields.for_donor'))->placeholder(__('admin.fields.everyone')),
                IconColumn::make('is_published')->label(__('admin.fields.is_published'))->boolean(),
                TextColumn::make('views_count')->label(__('admin.fields.views'))->sortable(),
                TextColumn::make('link')->label(__('admin.fields.link'))->state(fn (PublicReport $record) => $record->url())
                    ->copyable()->limit(30)->extraAttributes(['dir' => 'ltr']),
            ])
            ->recordActions([
                Action::make('open')->label(__('admin.actions.open'))->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->visible(fn (PublicReport $record) => $record->is_published)
                    ->url(fn (PublicReport $record) => $record->url())->openUrlInNewTab(),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageReports::route('/')];
    }
}
