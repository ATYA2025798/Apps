<?php

namespace App\Filament\Resources\Dispenses;

use App\Enums\PaymentMethod;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopedToPharmacy;
use App\Filament\Resources\Dispenses\Pages\ListDispenses;
use App\Filament\Resources\Dispenses\Pages\ViewDispense;
use App\Filament\Support\Fmt;
use App\Models\Dispense;
use App\Models\DispenseItem;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Dispenses (sales) — read-only; Arabic PDF invoice per dispense. */
class DispenseResource extends Resource
{
    use LocalizedResource, ScopedToPharmacy;

    protected static ?string $model = Dispense::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'number';

    protected static function labelKey(): string
    {
        return 'dispense';
    }

    protected static function groupKey(): string
    {
        return 'daily';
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
                TextEntry::make('dispensed_at')->label(__('admin.fields.date'))->formatStateUsing(fn (Dispense $record) => Fmt::local($record->dispensed_at)),
                TextEntry::make('pharmacist.name')->label(__('admin.fields.pharmacist'))->placeholder('-'),
                TextEntry::make('pharmacy.name')->label(__('admin.resources.pharmacy.one')),
                TextEntry::make('payment_method')->label(__('admin.fields.payment_method'))->badge(),
                TextEntry::make('total_minor')->label(__('admin.fields.total'))->formatStateUsing(fn ($state) => Fmt::money($state))->weight('bold'),
                IconEntry::make('with_prescription')->label(__('admin.fields.with_prescription'))->boolean(),
                IconEntry::make('created_offline')->label(__('admin.fields.offline'))->boolean(),
                IconEntry::make('has_conflict')->label(__('admin.fields.has_conflict'))->boolean()->trueColor('danger')->falseColor('success'),
            ]),
            RepeatableEntry::make('items')->label(__('admin.sections.items'))->columns(6)->columnSpanFull()->schema([
                TextEntry::make('medicine.name_ar')->label(__('admin.resources.medicine.one'))
                    ->formatStateUsing(fn (DispenseItem $record) => $record->medicine?->displayName()),
                TextEntry::make('batch.batch_no')->label(__('admin.fields.batch_no'))->placeholder(__('admin.fields.no_batch')),
                TextEntry::make('batch.expiry_date')->label(__('admin.fields.expiry_date'))->placeholder('-')
                    ->formatStateUsing(fn (DispenseItem $record) => $record->batch?->expiry_date?->toDateString()),
                TextEntry::make('quantity')->label(__('admin.fields.quantity')),
                TextEntry::make('unit_price_minor')->label(__('admin.fields.price'))->formatStateUsing(fn ($state) => Fmt::money($state)),
                TextEntry::make('line_total_minor')->label(__('admin.fields.total'))->formatStateUsing(fn ($state) => Fmt::money($state)),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('dispensed_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['pharmacist', 'pharmacy'])->withCount('items'))
            ->columns([
                TextColumn::make('number')->label(__('admin.fields.number'))->searchable()->fontFamily('mono'),
                TextColumn::make('dispensed_at')->label(__('admin.fields.date'))->formatStateUsing(fn (Dispense $r) => Fmt::local($r->dispensed_at))->sortable(),
                TextColumn::make('pharmacy.name')->label(__('admin.resources.pharmacy.one'))->visible(self::isAdminViewer())->toggleable(),
                TextColumn::make('pharmacist.name')->label(__('admin.fields.pharmacist'))->toggleable(),
                TextColumn::make('items_count')->label(__('admin.fields.items')),
                TextColumn::make('total_minor')->label(__('admin.fields.total'))->formatStateUsing(fn ($state) => Fmt::money($state))->sortable(),
                TextColumn::make('payment_method')->label(__('admin.fields.payment_method'))->badge(),
                IconColumn::make('created_offline')->label(__('admin.fields.offline'))->boolean()->toggleable(),
                IconColumn::make('has_conflict')->label(__('admin.fields.has_conflict'))->boolean()->trueColor('danger')->falseColor('gray'),
            ])
            ->filters([
                TernaryFilter::make('has_conflict')->label(__('admin.fields.has_conflict')),
                TernaryFilter::make('created_offline')->label(__('admin.fields.offline')),
                SelectFilter::make('payment_method')->label(__('admin.fields.payment_method'))->options(PaymentMethod::class),
                SelectFilter::make('pharmacy_id')->label(__('admin.resources.pharmacy.one'))->relationship('pharmacy', 'name')->visible(self::isAdminViewer()),
                Filter::make('period')->schema([
                    DatePicker::make('from')->label(__('admin.fields.from')),
                    DatePicker::make('to')->label(__('admin.fields.to')),
                ])->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn ($query, $d) => $query->whereDate('dispensed_at', '>=', $d))
                    ->when($data['to'] ?? null, fn ($query, $d) => $query->whereDate('dispensed_at', '<=', $d))),
            ])
            ->recordActions([self::invoiceAction(), ViewAction::make()]);
    }

    public static function invoiceAction(): Action
    {
        return Action::make('invoice')->label(__('admin.actions.invoice_pdf'))->icon(Heroicon::OutlinedDocumentArrowDown)->color('gray')
            ->url(fn (Dispense $record) => route('exports.invoice', $record), shouldOpenInNewTab: true);
    }

    public static function getPages(): array
    {
        return ['index' => ListDispenses::route('/'), 'view' => ViewDispense::route('/{record}')];
    }
}
