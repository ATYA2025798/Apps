<?php

namespace App\Filament\Resources\Sales;

use App\Actions\Sales\MarkSaleReviewed;
use App\Enums\LimitOverride;
use App\Enums\PaymentMethod;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopedToShop;
use App\Filament\Resources\Sales\Pages\ListSales;
use App\Filament\Resources\Sales\Pages\ViewSale;
use App\Filament\Support\Fmt;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Queries\SalesReport;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Receipts (read-only). The owner reviews credit sales that went over the limit offline. */
class SaleResource extends Resource
{
    use LocalizedResource, ScopedToShop;

    protected static ?string $model = Sale::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'number';

    protected static function labelKey(): string
    {
        return 'sale';
    }

    protected static function groupKey(): string
    {
        return 'daily';
    }

    public static function getNavigationBadge(): ?string
    {
        $n = Sale::query()->forShop(auth()->user())->needsReview()->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(4)->columnSpanFull()->schema([
                TextEntry::make('number')->label(__('admin.fields.number')),
                TextEntry::make('sold_at')->label(__('admin.fields.date'))->formatStateUsing(fn (Sale $record) => Fmt::local($record->sold_at)),
                TextEntry::make('cashier.name')->label(__('admin.fields.cashier')),
                TextEntry::make('customer.name')->label(__('admin.resources.customer.one'))->placeholder('-'),
                TextEntry::make('payment_method')->label(__('admin.fields.payment_method'))->badge(),
                TextEntry::make('total_minor')->label(__('admin.fields.total'))->formatStateUsing(fn ($state) => Fmt::money($state))->weight('bold'),
                TextEntry::make('discount_minor')->label(__('admin.fields.discount'))->formatStateUsing(fn ($state) => Fmt::money($state)),
                TextEntry::make('profit')->label(__('admin.fields.profit'))->state(fn (Sale $record) => Fmt::money($record->profitMinor())),
                TextEntry::make('paid_cash_minor')->label(__('enums.payment_method.cash'))->formatStateUsing(fn ($state) => Fmt::money($state)),
                TextEntry::make('paid_app_minor')->label(__('enums.payment_method.app'))->formatStateUsing(fn ($state) => Fmt::money($state)),
                TextEntry::make('debt_minor')->label(__('enums.payment_method.debt'))->formatStateUsing(fn ($state) => Fmt::money($state)),
                TextEntry::make('foreign')->label(__('admin.fields.paid_in'))->placeholder('-')
                    ->state(fn (Sale $record) => $record->cash_foreign_minor ? Fmt::money($record->cash_foreign_minor, $record->currency).' × '.rtrim(rtrim((string) $record->exchange_rate, '0'), '.') : null),
                TextEntry::make('limit_override')->label(__('admin.fields.limit_override'))->badge(),
                IconEntry::make('created_offline')->label(__('admin.fields.offline'))->boolean(),
                TextEntry::make('reviewed_at')->label(__('admin.fields.reviewed_at'))->placeholder('-')
                    ->formatStateUsing(fn (Sale $record) => Fmt::local($record->reviewed_at)),
            ]),
            RepeatableEntry::make('items')->label(__('admin.sections.items'))->columns(5)->columnSpanFull()->schema([
                TextEntry::make('name')->label(__('admin.resources.product.one')),
                TextEntry::make('qty_milli')->label(__('admin.fields.quantity'))->formatStateUsing(fn (SaleItem $record) => Fmt::qty($record->qty_milli)),
                TextEntry::make('unit_price_minor')->label(__('admin.fields.price'))->formatStateUsing(fn ($state) => Fmt::money($state)),
                TextEntry::make('line_total_minor')->label(__('admin.fields.total'))->formatStateUsing(fn ($state) => Fmt::money($state)),
                TextEntry::make('profit')->label(__('admin.fields.profit'))->state(fn (SaleItem $record) => Fmt::money($record->line_total_minor - $record->line_cost_minor)),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sold_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['cashier', 'customer']))
            ->columns([
                TextColumn::make('number')->label(__('admin.fields.number'))->searchable()->fontFamily('mono'),
                TextColumn::make('sold_at')->label(__('admin.fields.date'))->formatStateUsing(fn (Sale $record) => Fmt::local($record->sold_at))->sortable(),
                TextColumn::make('cashier.name')->label(__('admin.fields.cashier'))->toggleable(),
                TextColumn::make('customer.name')->label(__('admin.resources.customer.one'))->placeholder('-')->searchable(),
                TextColumn::make('total_minor')->label(__('admin.fields.total'))->formatStateUsing(fn ($state) => Fmt::money($state))->sortable(),
                TextColumn::make('profit')->label(__('admin.fields.profit'))->state(fn (Sale $record) => Fmt::money($record->profitMinor()))->toggleable(),
                TextColumn::make('payment_method')->label(__('admin.fields.payment_method'))->badge(),
                TextColumn::make('limit_override')->label(__('admin.fields.limit_override'))->badge()
                    ->visible(fn () => true)->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('created_offline')->label(__('admin.fields.offline'))->boolean()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('needs_review')->label(__('admin.filters.needs_review'))->query(fn (Builder $query) => $query->needsReview()),
                SelectFilter::make('payment_method')->label(__('admin.fields.payment_method'))->options(PaymentMethod::class),
                SelectFilter::make('cashier_id')->label(__('admin.fields.cashier'))
                    ->relationship('cashier', 'name', fn (Builder $query) => $query->where('shop_id', auth()->user()->shop_id)),
                Filter::make('period')->label(__('admin.report.period'))->schema([
                    DatePicker::make('from')->label(__('admin.fields.from')),
                    DatePicker::make('to')->label(__('admin.fields.to')),
                ])->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn ($query, $d) => $query->where('sold_at', '>=', SalesReport::bounds($d, $d)[0]))
                    ->when($data['to'] ?? null, fn ($query, $d) => $query->where('sold_at', '<', SalesReport::bounds($d, $d)[1]))),
            ])
            ->recordActions([self::reviewAction(), ViewAction::make()]);
    }

    public static function reviewAction(): Action
    {
        return Action::make('review')->label(__('admin.actions.mark_reviewed'))->icon(Heroicon::OutlinedCheckBadge)->color('warning')
            ->visible(fn (Sale $record) => $record->limit_override === LimitOverride::Unverified && $record->reviewed_at === null)
            ->requiresConfirmation()->modalDescription(__('admin.messages.review_desc'))
            ->action(function (Sale $record) {
                app(MarkSaleReviewed::class)->handle($record, auth()->user());
                Notification::make()->success()->title(__('admin.messages.saved'))->send();
            });
    }

    public static function getPages(): array
    {
        return ['index' => ListSales::route('/'), 'view' => ViewSale::route('/{record}')];
    }
}
