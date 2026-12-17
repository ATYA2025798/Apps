<?php

namespace App\Filament\Resources\Subscribers\RelationManagers;

use App\Enums\LedgerType;
use App\Filament\Support\Fmt;
use App\Models\LedgerEntry;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** The subscriber's statement: append-only ledger lines (+ owed, − paid). */
class LedgerEntriesRelationManager extends RelationManager
{
    protected static string $relationship = 'ledgerEntries';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.sections.statement');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('occurred_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with('creator'))
            ->columns([
                TextColumn::make('occurred_at')->label(__('admin.fields.date'))->formatStateUsing(fn (LedgerEntry $record) => Fmt::local($record->occurred_at))->sortable(),
                TextColumn::make('type')->label(__('admin.fields.type'))->badge(),
                TextColumn::make('amount_minor')->label(__('admin.fields.amount'))
                    ->formatStateUsing(fn ($state) => ($state > 0 ? '+' : '').Fmt::money($state))
                    ->color(fn ($state) => $state > 0 ? 'danger' : 'success')->weight('bold'),
                TextColumn::make('description')->label(__('admin.fields.description'))->placeholder('-')->wrap(),
                TextColumn::make('creator.name')->label(__('admin.fields.by'))->placeholder('-')->toggleable(),
            ])
            ->filters([SelectFilter::make('type')->label(__('admin.fields.type'))->options(LedgerType::class)]);
    }
}
