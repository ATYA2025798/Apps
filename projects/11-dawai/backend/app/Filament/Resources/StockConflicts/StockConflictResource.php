<?php

namespace App\Filament\Resources\StockConflicts;

use App\Actions\Dispense\ResolveConflict;
use App\Enums\ConflictKind;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopedToPharmacy;
use App\Filament\Resources\Dispenses\DispenseResource;
use App\Filament\Resources\StockConflicts\Pages\ListStockConflicts;
use App\Filament\Support\Fmt;
use App\Models\StockConflict;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Offline dispenses the server could not fully honour: over-sold (clipped to zero) or pinned to an expired batch. */
class StockConflictResource extends Resource
{
    use LocalizedResource, ScopedToPharmacy;

    protected static ?string $model = StockConflict::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static ?int $navigationSort = 2;

    protected static function labelKey(): string
    {
        return 'stock_conflict';
    }

    protected static function groupKey(): string
    {
        return 'daily';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $n = static::getEloquentQuery()->open()->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['medicine', 'batch', 'dispense', 'pharmacy', 'resolver']))
            ->columns([
                TextColumn::make('created_at')->label(__('admin.fields.date'))->formatStateUsing(fn (StockConflict $r) => Fmt::local($r->created_at))->sortable(),
                TextColumn::make('pharmacy.name')->label(__('admin.resources.pharmacy.one'))->visible(self::isAdminViewer()),
                TextColumn::make('kind')->label(__('admin.fields.type'))->badge(),
                TextColumn::make('medicine.name_ar')->label(__('admin.resources.medicine.one'))->formatStateUsing(fn (StockConflict $r) => $r->medicine?->displayName()),
                TextColumn::make('batch.batch_no')->label(__('admin.fields.batch_no'))->placeholder('-')->fontFamily('mono'),
                TextColumn::make('dispense.number')->label(__('admin.resources.dispense.one'))->fontFamily('mono')
                    ->url(fn (StockConflict $r) => $r->dispense ? DispenseResource::getUrl('view', ['record' => $r->dispense]) : null),
                TextColumn::make('requested_qty')->label(__('admin.fields.requested')),
                TextColumn::make('fulfilled_qty')->label(__('admin.fields.fulfilled')),
                TextColumn::make('shortfall')->label(__('admin.fields.shortfall'))->state(fn (StockConflict $r) => $r->shortfall())->color('danger')->weight('bold'),
                TextColumn::make('resolved_at')->label(__('admin.fields.resolved_at'))->placeholder(__('admin.fields.open'))
                    ->formatStateUsing(fn (StockConflict $r) => Fmt::local($r->resolved_at).' · '.$r->resolver?->name),
                TextColumn::make('note')->label(__('admin.fields.notes'))->wrap()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('open')->label(__('admin.filters.open_only'))->default(true)
                    ->queries(true: fn (Builder $query) => $query->whereNull('resolved_at'), false: fn (Builder $query) => $query->whereNotNull('resolved_at')),
                SelectFilter::make('kind')->label(__('admin.fields.type'))->options(ConflictKind::class),
            ])
            ->recordActions([
                Action::make('resolve')->label(__('admin.actions.resolve'))->icon(Heroicon::OutlinedCheckBadge)->color('success')
                    ->visible(fn (StockConflict $r) => (bool) auth()->user()?->can('resolve', $r))
                    ->modalDescription(__('admin.messages.resolve_desc'))
                    ->schema([TextInput::make('note')->label(__('admin.fields.notes'))->maxLength(500)])
                    ->action(function (StockConflict $record, array $data) {
                        app(ResolveConflict::class)->handle(auth()->user(), $record, $data['note'] ?? null);
                        Notification::make()->success()->title(__('admin.messages.saved'))->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListStockConflicts::route('/')];
    }
}
