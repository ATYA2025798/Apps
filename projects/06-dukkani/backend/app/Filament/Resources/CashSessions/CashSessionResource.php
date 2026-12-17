<?php

namespace App\Filament\Resources\CashSessions;

use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopedToShop;
use App\Filament\Resources\CashSessions\Pages\ListCashSessions;
use App\Filament\Support\Fmt;
use App\Models\CashSession;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Drawer sessions opened/closed from the app: expected vs counted cash. */
class CashSessionResource extends Resource
{
    use LocalizedResource, ScopedToShop;

    protected static ?string $model = CashSession::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static ?int $navigationSort = 3;

    protected static function labelKey(): string
    {
        return 'cash_session';
    }

    protected static function groupKey(): string
    {
        return 'daily';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('opened_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user')->withCount('sales'))
            ->columns([
                TextColumn::make('user.name')->label(__('admin.fields.cashier')),
                TextColumn::make('opened_at')->label(__('admin.fields.opened_at'))->formatStateUsing(fn (CashSession $record) => Fmt::local($record->opened_at))->sortable(),
                TextColumn::make('closed_at')->label(__('admin.fields.closed_at'))->formatStateUsing(fn (CashSession $record) => Fmt::local($record->closed_at))
                    ->placeholder(__('admin.fields.open_now'))->badge(fn (CashSession $record) => $record->isOpen())->color(fn (CashSession $record) => $record->isOpen() ? 'warning' : null),
                TextColumn::make('sales_count')->label(__('admin.resources.sale.many')),
                TextColumn::make('opening_minor')->label(__('admin.fields.opening'))->formatStateUsing(fn ($state) => Fmt::money($state)),
                TextColumn::make('expected_minor')->label(__('admin.fields.expected'))->formatStateUsing(fn ($state) => Fmt::money($state))->placeholder('-'),
                TextColumn::make('counted_minor')->label(__('admin.fields.counted'))->formatStateUsing(fn ($state) => Fmt::money($state))->placeholder('-'),
                TextColumn::make('difference_minor')->label(__('admin.fields.difference'))->placeholder('-')->badge()
                    ->formatStateUsing(fn ($state) => Fmt::money($state))
                    ->color(fn ($state) => $state === null ? 'gray' : ($state < 0 ? 'danger' : ($state > 0 ? 'warning' : 'success'))),
            ])
            ->filters([
                SelectFilter::make('user_id')->label(__('admin.fields.cashier'))
                    ->relationship('user', 'name', fn (Builder $query) => $query->where('shop_id', auth()->user()->shop_id)),
                TernaryFilter::make('closed_at')->label(__('admin.fields.closed_at'))->nullable(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListCashSessions::route('/')];
    }
}
