<?php

namespace App\Filament\Resources\Bills;

use App\Enums\BillingType;
use App\Enums\BillStatus;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Bills\Pages\ListBills;
use App\Filament\Support\Fmt;
use App\Models\Bill;
use App\Models\BillingPeriod;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Bills are produced by issuing a billing period; read-only here (corrections = adjustments on the subscriber). */
class BillResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Bill::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 2;

    protected static function labelKey(): string
    {
        return 'bill';
    }

    protected static function groupKey(): string
    {
        return 'billing';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with(['subscriber', 'period']))
            ->columns([
                TextColumn::make('number')->label(__('admin.fields.number'))->searchable(),
                TextColumn::make('subscriber.name')->label(__('admin.fields.subscriber'))->searchable()
                    ->description(fn (Bill $b) => $b->subscriber?->account_no),
                TextColumn::make('period.ends_on')->label(__('admin.fields.period'))->date('Y-m-d')
                    ->description(fn (Bill $b) => $b->period?->type->label()),
                TextColumn::make('billing_type')->label(__('admin.fields.billing_type'))->badge()->toggleable(),
                TextColumn::make('consumption_kwh')->label(__('admin.fields.consumption'))->placeholder('-')
                    ->state(fn (Bill $b) => match ($b->billing_type) {
                        BillingType::Metered => $b->consumption_kwh.' kWh',
                        BillingType::Ampere => $b->amperes.' A',
                        default => null,
                    }),
                TextColumn::make('amount_minor')->label(__('admin.fields.amount'))->formatStateUsing(fn ($state) => Fmt::money($state))
                    ->description(fn (Bill $b) => $b->above_cap ? __('admin.cap.above_short') : null)
                    ->summarize(Sum::make()->label('')->formatStateUsing(fn ($state) => Fmt::money((int) $state))),
                TextColumn::make('paid_minor')->label(__('admin.fields.paid'))->formatStateUsing(fn ($state) => Fmt::money($state))
                    ->summarize(Sum::make()->label('')->formatStateUsing(fn ($state) => Fmt::money((int) $state))),
                TextColumn::make('status')->label(__('admin.fields.status'))->badge(),
                TextColumn::make('due_date')->label(__('admin.fields.due_date'))->date('Y-m-d')->sortable()->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('admin.fields.status'))->options(BillStatus::class),
                SelectFilter::make('billing_period_id')->label(__('admin.fields.period'))
                    ->options(fn () => BillingPeriod::query()->latest('ends_on')->limit(60)->get()->mapWithKeys(fn ($p) => [$p->id => $p->label()])),
                SelectFilter::make('billing_type')->label(__('admin.fields.billing_type'))->options(BillingType::class),
                Filter::make('overdue')->label(__('admin.filters.overdue'))
                    ->query(fn (Builder $query) => $query->open()->whereDate('due_date', '<', now(config('muwalledi.display_timezone'))->toDateString())),
                Filter::make('above_cap')->label(__('admin.filters.above_cap'))->query(fn (Builder $query) => $query->where('above_cap', true)),
            ])
            ->recordActions([
                Action::make('pdf')->label('PDF')->icon(Heroicon::OutlinedPrinter)->color('gray')
                    ->url(fn (Bill $record) => route('docs.bill', $record), true),
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ListBills::route('/')];
    }
}
