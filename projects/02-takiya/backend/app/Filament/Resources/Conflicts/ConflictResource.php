<?php

namespace App\Filament\Resources\Conflicts;

use App\Actions\Claims\ResolveConflict;
use App\Enums\ConflictStatus;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Conflicts\Pages\ListConflicts;
use App\Filament\Support\Fmt;
use App\Models\MealClaim;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Second claims for the same household + batch (e.g. two offline devices). Never deleted — reviewed. */
class ConflictResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = MealClaim::class;

    protected static ?string $slug = 'conflicts';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static ?int $navigationSort = 4;

    protected static function labelKey(): string
    {
        return 'conflict';
    }

    protected static function groupKey(): string
    {
        return 'distribution';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('conflict_flag', true)
            ->with(['household', 'batch', 'point', 'distributor', 'conflictOf.distributor', 'conflictOf.point', 'reviewer']);
    }

    public static function getNavigationBadge(): ?string
    {
        $n = MealClaim::query()->where('conflict_flag', true)->where('conflict_status', ConflictStatus::Pending)->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('claimed_at', 'desc')
            ->columns([
                TextColumn::make('household.head_name')->label(__('admin.fields.head_name'))->searchable(['head_name', 'card_number'])
                    ->description(fn (MealClaim $record) => $record->household?->card_number),
                TextColumn::make('batch.date')->label(__('admin.resources.batch.one'))
                    ->state(fn (MealClaim $record) => $record->batch?->dish)->description(fn (MealClaim $record) => $record->batch?->date->toDateString()),
                TextColumn::make('first')->label(__('admin.fields.first_claim'))
                    ->state(fn (MealClaim $record) => static::place($record->conflictOf))->description(fn (MealClaim $record) => static::hand($record->conflictOf)),
                TextColumn::make('second')->label(__('admin.fields.second_claim'))
                    ->state(fn (MealClaim $record) => static::place($record))->description(fn (MealClaim $record) => static::hand($record)),
                TextColumn::make('portions')->label(__('admin.fields.portions')),
                TextColumn::make('conflict_status')->label(__('admin.fields.conflict_status'))->badge(),
                TextColumn::make('reviewer.name')->label(__('admin.fields.reviewed_by'))->placeholder('-')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('review_note')->label(__('admin.fields.review_note'))->placeholder('-')->limit(40)->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('conflict_status')->label(__('admin.fields.conflict_status'))->options(ConflictStatus::class)
                    ->default(ConflictStatus::Pending->value),
                SelectFilter::make('point_id')->label(__('admin.fields.point'))->relationship('point', 'name'),
            ])
            ->recordActions([
                static::resolveAction(ConflictStatus::Approved, 'success', Heroicon::OutlinedCheckCircle),
                static::resolveAction(ConflictStatus::Voided, 'danger', Heroicon::OutlinedXCircle),
            ]);
    }

    private static function place(?MealClaim $claim): string
    {
        return $claim ? Fmt::local($claim->claimed_at, 'H:i').' '.$claim->point?->name : '-';
    }

    private static function hand(?MealClaim $claim): ?string
    {
        return $claim ? implode('، ', array_filter([$claim->distributor?->name, $claim->device_id])) : null;
    }

    protected static function resolveAction(ConflictStatus $decision, string $color, Heroicon $icon): Action
    {
        return Action::make($decision->value)->label(__('admin.actions.conflict_'.$decision->value))->color($color)->icon($icon)
            ->visible(fn (MealClaim $record) => $record->conflict_status === ConflictStatus::Pending && auth()->user()->can('resolve', $record))
            ->modalDescription(__('admin.messages.conflict_'.$decision->value.'_desc'))
            ->schema([Textarea::make('note')->label(__('admin.fields.review_note'))->maxLength(500)->required($decision === ConflictStatus::Voided)])
            ->action(function (MealClaim $record, array $data) use ($decision) {
                app(ResolveConflict::class)->handle(auth()->user(), $record, $decision, $data['note'] ?? null);
                Notification::make()->title(__('admin.messages.saved'))->success()->send();
            });
    }

    public static function getPages(): array
    {
        return ['index' => ListConflicts::route('/')];
    }
}
