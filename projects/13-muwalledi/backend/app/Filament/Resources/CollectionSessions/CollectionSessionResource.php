<?php

namespace App\Filament\Resources\CollectionSessions;

use App\Actions\Collection\CloseSession;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\CollectionSessions\Pages\ListCollectionSessions;
use App\Filament\Resources\Lines\LineResource;
use App\Filament\Support\Fmt;
use App\Models\CollectionSession;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Collectors' daily cash settlements: collected cash vs handed over, difference highlighted; staff confirm. */
class CollectionSessionResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = CollectionSession::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static ?int $navigationSort = 5;

    protected static function labelKey(): string
    {
        return 'collection_session';
    }

    protected static function groupKey(): string
    {
        return 'daily';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('day', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with(['collector', 'confirmer']))
            ->columns([
                TextColumn::make('day')->label(__('admin.fields.date'))->date('Y-m-d')->sortable(),
                TextColumn::make('collector.name')->label(__('admin.fields.collector')),
                TextColumn::make('payments_count')->label(__('admin.fields.payments_count')),
                TextColumn::make('collected_cash_minor')->label(__('admin.fields.collected_cash'))->formatStateUsing(fn ($state) => Fmt::money($state))
                    ->summarize(Sum::make()->label('')->formatStateUsing(fn ($state) => Fmt::money((int) $state))),
                TextColumn::make('handed_over_minor')->label(__('admin.fields.handed_over'))->formatStateUsing(fn ($state) => Fmt::money($state))
                    ->summarize(Sum::make()->label('')->formatStateUsing(fn ($state) => Fmt::money((int) $state))),
                TextColumn::make('difference_minor')->label(__('admin.fields.difference'))->weight('bold')
                    ->formatStateUsing(fn ($state) => Fmt::signed((int) $state))
                    ->color(fn ($state) => $state < 0 ? 'danger' : ($state > 0 ? 'warning' : 'success'))
                    ->summarize(Sum::make()->label('')->formatStateUsing(fn ($state) => Fmt::money((int) $state))),
                TextColumn::make('confirmed_at')->label(__('admin.fields.confirmed'))->placeholder(__('admin.placeholders.not_confirmed'))
                    ->formatStateUsing(fn (CollectionSession $r) => Fmt::local($r->confirmed_at))
                    ->description(fn (CollectionSession $r) => $r->confirmer?->name),
                TextColumn::make('notes')->label(__('admin.fields.notes'))->placeholder('-')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('collector_id')->label(__('admin.fields.collector'))->options(fn () => LineResource::collectorOptions()),
                Filter::make('shortage')->label(__('admin.filters.shortage'))->query(fn (Builder $query) => $query->where('difference_minor', '<', 0)),
                Filter::make('unconfirmed')->label(__('admin.filters.unconfirmed'))->query(fn (Builder $query) => $query->whereNull('confirmed_at')),
            ])
            ->recordActions([
                Action::make('confirm')->label(__('admin.actions.confirm'))->icon(Heroicon::OutlinedCheckBadge)->color('success')
                    ->visible(fn (CollectionSession $r) => $r->confirmed_at === null && auth()->user()->isStaff())
                    ->requiresConfirmation()
                    ->modalDescription(fn (CollectionSession $r) => __('admin.messages.confirm_session', ['diff' => Fmt::money($r->difference_minor)]))
                    ->action(function (CollectionSession $r) {
                        app(CloseSession::class)->confirm($r, auth()->user());
                        Notification::make()->success()->title(__('admin.messages.saved'))->send();
                    }),
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ListCollectionSessions::route('/')];
    }
}
