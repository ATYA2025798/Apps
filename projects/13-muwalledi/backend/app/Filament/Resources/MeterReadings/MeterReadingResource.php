<?php

namespace App\Filament\Resources\MeterReadings;

use App\Enums\ReadingFlag;
use App\Enums\ReadingSource;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\MeterReadings\Pages\ListMeterReadings;
use App\Filament\Support\Fmt;
use App\Models\MeterReading;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Field readings with their meter photo. Anomalies wait here for the owner's review. */
class MeterReadingResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = MeterReading::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCamera;

    protected static ?int $navigationSort = 2;

    protected static function labelKey(): string
    {
        return 'meter_reading';
    }

    protected static function groupKey(): string
    {
        return 'daily';
    }

    public static function getNavigationBadge(): ?string
    {
        $n = MeterReading::query()->needsReview()->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('read_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with(['subscriber', 'collector']))
            ->columns([
                ImageColumn::make('photo_path')->label(__('admin.fields.photo'))->disk('public')->square()->imageHeight(44)
                    ->defaultImageUrl(null)->placeholder(fn (MeterReading $r) => $r->needsPhoto() ? __('admin.placeholders.photo_pending') : '-'),
                TextColumn::make('read_at')->label(__('admin.fields.read_at'))->formatStateUsing(fn (MeterReading $record) => Fmt::local($record->read_at))->sortable(),
                TextColumn::make('subscriber.name')->label(__('admin.fields.subscriber'))->searchable()
                    ->description(fn (MeterReading $r) => $r->subscriber?->account_no),
                TextColumn::make('value')->label(__('admin.fields.value'))->numeric()->suffix(' kWh'),
                TextColumn::make('consumption')->label(__('admin.fields.consumption'))->numeric()->sortable(),
                TextColumn::make('flag')->label(__('admin.fields.flag'))->badge()
                    ->description(fn (MeterReading $r) => $r->reviewed_at ? __('admin.placeholders.reviewed') : null),
                TextColumn::make('collector.name')->label(__('admin.fields.collector'))->placeholder('-')->toggleable(),
                TextColumn::make('source')->label(__('admin.fields.source'))->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('flag')->label(__('admin.fields.flag'))->options(ReadingFlag::class),
                Filter::make('needs_review')->label(__('admin.filters.needs_review'))->query(fn (Builder $query) => $query->needsReview()),
                Filter::make('photo_pending')->label(__('admin.filters.photo_pending'))
                    ->query(fn (Builder $query) => $query->where('source', ReadingSource::App->value)->whereNull('photo_path')),
                SelectFilter::make('collector_id')->label(__('admin.fields.collector'))->relationship('collector', 'name'),
            ])
            ->recordActions([
                Action::make('photo')->label(__('admin.actions.view_photo'))->icon(Heroicon::OutlinedPhoto)->color('gray')->iconButton()->tooltip(__('admin.actions.view_photo'))
                    ->visible(fn (MeterReading $r) => $r->photo_path !== null)
                    ->modalSubmitAction(false)->modalCancelActionLabel(__('admin.actions.close'))
                    ->schema(fn (MeterReading $r) => [
                        ImageEntry::make('photo_path')->hiddenLabel()->disk('public')->imageHeight(360),
                        TextEntry::make('summary')->hiddenLabel()->state(__('admin.messages.reading_summary', [
                            'value' => $r->value, 'consumption' => $r->consumption ?? '-', 'flag' => $r->flag->label(),
                        ])),
                    ]),
                self::reviewAction()->iconButton()->tooltip(__('admin.actions.mark_reviewed')),
            ])
            ->toolbarActions([
                BulkAction::make('review')->label(__('admin.actions.mark_reviewed'))->icon(Heroicon::OutlinedCheckBadge)
                    ->visible(fn () => auth()->user()->isAdmin())
                    ->action(function (Collection $records) {
                        MeterReading::query()->whereKey($records->modelKeys())->whereNull('reviewed_at')
                            ->update(['reviewed_at' => now(), 'reviewed_by' => auth()->id()]);
                        Notification::make()->success()->title(__('admin.messages.saved'))->send();
                    }),
            ]);
    }

    public static function reviewAction(): Action
    {
        return Action::make('review')->label(__('admin.actions.mark_reviewed'))->icon(Heroicon::OutlinedCheckBadge)->color('success')
            ->visible(fn (MeterReading $r) => auth()->user()->isAdmin() && $r->isAnomaly() && $r->reviewed_at === null)
            ->requiresConfirmation()
            ->action(function (MeterReading $r) {
                $r->update(['reviewed_at' => now(), 'reviewed_by' => auth()->id()]);
                Notification::make()->success()->title(__('admin.messages.saved'))->send();
            });
    }

    public static function canCreate(): bool
    {
        return false; // readings come from the app or the subscriber page (admin)
    }

    public static function getPages(): array
    {
        return ['index' => ListMeterReadings::route('/')];
    }
}
