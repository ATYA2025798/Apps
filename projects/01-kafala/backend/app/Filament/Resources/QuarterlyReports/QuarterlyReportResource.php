<?php

namespace App\Filament\Resources\QuarterlyReports;

use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\QuarterlyReports\Pages\ListQuarterlyReports;
use App\Models\QuarterlyReport;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class QuarterlyReportResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = QuarterlyReport::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentChartBar;

    protected static function labelKey(): string
    {
        return 'report';
    }

    protected static function groupKey(): string
    {
        return 'reports';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->emptyStateHeading(static::getEmptyStateHeading())->emptyStateDescription(null)
            ->defaultSort('generated_at', 'desc')
            ->columns([
                TextColumn::make('period')->label(__('admin.fields.period'))->sortable(),
                TextColumn::make('orphan.full_name')->label(__('admin.fields.orphan'))->searchable(),
                TextColumn::make('orphan.code')->label(__('admin.fields.code')),
                TextColumn::make('sponsor.name')->label(__('admin.fields.sponsor'))->placeholder(__('admin.messages.staff_copy')),
                TextColumn::make('generated_at')->label(__('admin.fields.generated_at'))->dateTime('Y-m-d H:i'),
            ])
            ->filters([
                SelectFilter::make('period')->label(__('admin.fields.period'))
                    ->options(fn () => QuarterlyReport::query()->distinct()->orderByDesc('period')->pluck('period', 'period')->all()),
            ])
            ->recordActions([
                Action::make('download')->label(__('admin.actions.download'))->icon(Heroicon::OutlinedArrowDownTray)
                    ->url(fn (QuarterlyReport $record) => route('admin.media.report', $record))->openUrlInNewTab(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListQuarterlyReports::route('/')];
    }
}
