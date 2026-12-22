<?php

namespace App\Filament\Resources\Batches;

use App\Actions\Exchange\CreateOffer;
use App\Actions\Stock\AdjustStock;
use App\Actions\Stock\ReceiveBatch;
use App\Enums\ExpiryBand;
use App\Enums\MovementType;
use App\Enums\OfferReason;
use App\Exceptions\BusinessRuleException;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopedToPharmacy;
use App\Filament\Resources\Batches\Pages\ListBatches;
use App\Filament\Support\Fmt;
use App\Models\Batch;
use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Support\Clock;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Stock by batch (تشغيلة). Rows are coloured by how close they are to expiry. Stock changes only through actions. */
class BatchResource extends Resource
{
    use LocalizedResource, ScopedToPharmacy;

    protected static ?string $model = Batch::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'batch_no';

    protected static function labelKey(): string
    {
        return 'batch';
    }

    protected static function groupKey(): string
    {
        return 'stock';
    }

    public static function canCreate(): bool
    {
        return false; // goods are received through the "receive" action (ReceiveBatch)
    }

    public static function table(Table $table): Table
    {
        $admin = self::isAdminViewer();

        return $table
            ->defaultSort('expiry_date')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['medicine', 'pharmacy']))
            ->columns([
                TextColumn::make('medicine.name_ar')->label(__('admin.resources.medicine.one'))->searchable(['name_ar', 'name_en', 'barcode'])->weight('bold')
                    ->description(fn (Batch $r) => "\u{2066}{$r->medicine?->strength}\u{2069}، ".$r->medicine?->form?->label()),
                TextColumn::make('pharmacy.name')->label(__('admin.resources.pharmacy.one'))->visible($admin)->toggleable(),
                TextColumn::make('batch_no')->label(__('admin.fields.batch_no'))->searchable(),
                TextColumn::make('expiry_date')->label(__('admin.fields.expiry_date'))->sortable()
                    ->formatStateUsing(fn (Batch $r) => Fmt::life($r->expiry_date)),
                TextColumn::make('quantity')->label(__('admin.fields.quantity'))->sortable()->weight('bold'),
                TextColumn::make('reserved_qty')->label(__('admin.fields.reserved'))->toggleable()->color(fn ($state) => $state ? 'primary' : 'gray'),
                TextColumn::make('purchase_price_minor')->label(__('admin.fields.purchase_price'))->formatStateUsing(fn ($state) => Fmt::money($state))->toggleable(),
                TextColumn::make('sale_price_minor')->label(__('admin.fields.sale_price'))->formatStateUsing(fn ($state) => Fmt::money($state)),
                TextColumn::make('value')->label(__('admin.fields.stock_value'))->state(fn (Batch $r) => Fmt::money($r->quantity * $r->purchase_price_minor))->toggleable(),
                TextColumn::make('supplier')->label(__('admin.fields.supplier'))->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('expires')->schema([
                    DatePicker::make('from')->label(__('admin.filters.expires_from')),
                    DatePicker::make('to')->label(__('admin.filters.expires_to')),
                ])->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn ($query, $d) => $query->whereDate('expiry_date', '>=', $d))
                    ->when($data['to'] ?? null, fn ($query, $d) => $query->whereDate('expiry_date', '<=', $d)))
                    ->indicateUsing(fn (array $data) => ($data['from'] ?? null) || ($data['to'] ?? null) ? __('admin.filters.expires', ['from' => $data['from'] ?? '…', 'to' => $data['to'] ?? '…']) : null),
                SelectFilter::make('band')->label(__('admin.fields.expiry_band'))->options(ExpiryBand::class)
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        'expired' => $query->whereDate('expiry_date', '<', Clock::today()),
                        'd30' => $query->whereDate('expiry_date', '>=', Clock::today())->whereDate('expiry_date', '<=', Clock::today()->addDays(30)),
                        'd90' => $query->whereDate('expiry_date', '>', Clock::today()->addDays(30))->whereDate('expiry_date', '<=', Clock::today()->addDays(90)),
                        'ok' => $query->whereDate('expiry_date', '>', Clock::today()->addDays(90)),
                        default => $query,
                    }),
                TernaryFilter::make('in_stock')->label(__('admin.filters.in_stock'))->default(true)
                    ->queries(true: fn (Builder $query) => $query->where('quantity', '>', 0), false: fn (Builder $query) => $query->where('quantity', 0)),
                SelectFilter::make('pharmacy_id')->label(__('admin.resources.pharmacy.one'))->relationship('pharmacy', 'name')->visible($admin),
            ])
            ->recordActions([self::adjustAction(), self::offerAction()]);
    }

    public static function receiveAction(): Action
    {
        return Action::make('receive')->label(__('admin.actions.receive'))->icon(Heroicon::OutlinedInboxArrowDown)
            ->visible(fn () => (bool) auth()->user()?->isOwner())
            ->schema([
                Select::make('medicine_id')->label(__('admin.resources.medicine.one'))->required()->searchable()
                    ->getSearchResultsUsing(fn (string $search) => Medicine::query()->search($search)->limit(30)->get()
                        ->mapWithKeys(fn (Medicine $m) => [$m->id => Fmt::medicine($m).'، '.$m->form->label()])->all())
                    ->getOptionLabelUsing(fn ($value) => Fmt::medicine(Medicine::find($value))),
                TextInput::make('batch_no')->label(__('admin.fields.batch_no'))->required()->maxLength(40)->extraInputAttributes(['dir' => 'ltr']),
                DatePicker::make('expiry_date')->label(__('admin.fields.expiry_date'))->required()->minDate(Clock::today()),
                TextInput::make('quantity')->label(__('admin.fields.quantity'))->required()->integer()->minValue(1),
                Fmt::moneyInput('purchase_price_minor', __('admin.fields.purchase_price'))->required(),
                Fmt::moneyInput('sale_price_minor', __('admin.fields.sale_price'))->required(),
                TextInput::make('supplier')->label(__('admin.fields.supplier'))->maxLength(120),
            ])
            ->action(function (array $data) {
                try {
                    $data['expiry_date'] = substr((string) $data['expiry_date'], 0, 10);
                    app(ReceiveBatch::class)->handle(auth()->user(), $data);
                    Notification::make()->success()->title(__('admin.messages.saved'))->send();
                } catch (BusinessRuleException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                }
            });
    }

    public static function adjustAction(): Action
    {
        return Action::make('adjust')->label(__('admin.actions.adjust_stock'))->icon(Heroicon::OutlinedAdjustmentsHorizontal)->color('gray')
            ->visible(fn (Batch $record) => (bool) auth()->user()?->can('update', $record))
            ->schema([
                Select::make('type')->label(__('admin.fields.type'))->required()->default(MovementType::Adjust->value)
                    ->options([MovementType::Adjust->value => MovementType::Adjust->label(), MovementType::Return->value => MovementType::Return->label()]),
                TextInput::make('delta')->label(__('admin.fields.qty_change'))->required()->integer()->helperText(__('admin.fields.qty_change_help'))->extraInputAttributes(['dir' => 'ltr']),
                TextInput::make('reason')->label(__('admin.fields.reason'))->required()->maxLength(190),
            ])
            ->action(function (Batch $record, array $data) {
                try {
                    app(AdjustStock::class)->handle(auth()->user(), $record, (int) $data['delta'], $data['reason'], MovementType::from($data['type']));
                    Notification::make()->success()->title(__('admin.messages.saved'))->send();
                } catch (BusinessRuleException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                }
            });
    }

    public static function offerAction(): Action
    {
        return Action::make('offer')->label(__('admin.actions.offer_exchange'))->icon(Heroicon::OutlinedArrowsRightLeft)
            ->visible(fn (Batch $record) => (bool) auth()->user()?->isOwner() && $record->samePharmacyAs(auth()->user()) && $record->available() > 0
                && $record->expiry_date->gte(Clock::today()->addDays((int) config('dawai.exchange_min_days_to_expiry'))))
            ->schema(fn (Batch $record) => [
                TextInput::make('quantity')->label(__('admin.fields.quantity'))->required()->integer()->minValue(1)->maxValue($record->available()),
                Fmt::moneyInput('price_minor', __('admin.fields.offer_price'))->required()->default($record->purchase_price_minor),
                Select::make('reason')->label(__('admin.fields.reason'))->options(OfferReason::class)->required()
                    ->default($record->band() === ExpiryBand::Ok ? OfferReason::Surplus->value : OfferReason::NearExpiry->value),
                DatePicker::make('expires_on')->label(__('admin.fields.offer_ends'))->minDate(Clock::today())
                    ->maxDate($record->expiry_date->copy()->subDays((int) config('dawai.exchange_min_days_to_expiry'))),
                TextInput::make('note')->label(__('admin.fields.notes'))->maxLength(500),
            ])
            ->action(function (Batch $record, array $data) {
                try {
                    app(CreateOffer::class)->handle(auth()->user(), ['batch_id' => $record->id] + $data
                        + ['expires_on' => isset($data['expires_on']) ? substr((string) $data['expires_on'], 0, 10) : null]);
                    Notification::make()->success()->title(__('admin.messages.offer_created'))->send();
                } catch (BusinessRuleException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                }
            });
    }

    public static function getPages(): array
    {
        return ['index' => ListBatches::route('/')];
    }

    /** @return array<int, string> */
    public static function pharmacyOptions(): array
    {
        return Pharmacy::query()->orderBy('name')->pluck('name', 'id')->all();
    }
}
