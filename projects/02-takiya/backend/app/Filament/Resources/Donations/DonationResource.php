<?php

namespace App\Filament\Resources\Donations;

use App\Actions\Donations\RecordDonation;
use App\Enums\Currency;
use App\Enums\DonationType;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Donations\Pages\ManageDonations;
use App\Filament\Support\Fmt;
use App\Models\CookingBatch;
use App\Models\Donation;
use App\Support\Money;
use App\Support\Qty;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** Donations are a ledger: recorded once (cash → ILS snapshot, in-kind → stock in), never edited. */
class DonationResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Donation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static ?int $navigationSort = 2;

    protected static function labelKey(): string
    {
        return 'donation';
    }

    protected static function groupKey(): string
    {
        return 'donors';
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        $cash = fn (Get $get) => $get('type') === DonationType::Cash->value || $get('type') === DonationType::Cash;

        return $schema->components([
            Select::make('donor_id')->label(__('admin.resources.donor.one'))->relationship('donor', 'name')->searchable()->preload()->required(),
            Select::make('type')->label(__('admin.fields.type'))->options(DonationType::class)->default(DonationType::Cash->value)->required()->live(),
            TextInput::make('amount')->label(__('admin.fields.amount'))->numeric()->minValue(0.01)->required($cash)->visible($cash),
            Select::make('currency')->label(__('admin.fields.currency'))->options(Currency::class)->default(Currency::ILS->value)
                ->required($cash)->visible($cash)->live()
                ->afterStateUpdated(fn (Set $set, $state) => $set('rate_to_ils', $state ? RecordDonation::defaultRate(Currency::from($state instanceof Currency ? $state->value : $state)) : null)),
            TextInput::make('rate_to_ils')->label(__('admin.fields.rate_to_ils'))->regex('/^\d+(\.\d{1,6})?$/')->default('1.000000')
                ->required($cash)->visible($cash)->extraInputAttributes(['dir' => 'ltr']),
            Select::make('item_id')->label(__('admin.resources.item.one'))->relationship('item', 'name')->searchable()->preload()
                ->required(fn (Get $get) => ! $cash($get))->visible(fn (Get $get) => ! $cash($get)),
            TextInput::make('quantity')->label(__('admin.fields.quantity'))->numeric()->minValue(0.001)
                ->required(fn (Get $get) => ! $cash($get))->visible(fn (Get $get) => ! $cash($get)),
            Select::make('batch_id')->label(__('admin.fields.for_batch'))->searchable()
                ->options(fn () => CookingBatch::query()->latest('date')->limit(60)->get()->mapWithKeys(fn ($b) => [$b->id => $b->date->toDateString().' — '.$b->dish])),
            DatePicker::make('received_at')->label(__('admin.fields.received_at'))->default(now('Asia/Gaza')->toDateString())->required(),
            Textarea::make('note')->label(__('admin.fields.notes'))->columnSpanFull(),
        ])->columns(2);
    }

    /** @param array<string, mixed> $data */
    public static function record(array $data): Donation
    {
        $type = $data['type'] instanceof DonationType ? $data['type'] : DonationType::from($data['type']);
        if ($type === DonationType::Cash) {
            $currency = $data['currency'] instanceof Currency ? $data['currency'] : Currency::from($data['currency']);
            $data['amount_minor'] = Money::parse((string) $data['amount'], $currency);
        }

        return app(RecordDonation::class)->handle($data);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('received_at', 'desc')
            ->columns([
                TextColumn::make('received_at')->label(__('admin.fields.received_at'))->date('Y-m-d')->sortable(),
                TextColumn::make('donor.name')->label(__('admin.resources.donor.one'))->searchable(),
                TextColumn::make('type')->label(__('admin.fields.type'))->badge(),
                TextColumn::make('value')->label(__('admin.fields.amount'))
                    ->state(fn (Donation $record) => $record->type === DonationType::Cash
                        ? Fmt::money($record->amount_minor, $record->currency)
                        : Qty::display($record->quantity).' '.$record->item?->unit.' '.$record->item?->name),
                TextColumn::make('amount_ils_minor')->label(__('admin.fields.amount_ils'))->formatStateUsing(fn ($state) => Fmt::money($state, 'ILS'))->placeholder('-'),
                TextColumn::make('batch.dish')->label(__('admin.fields.for_batch'))->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('type')->label(__('admin.fields.type'))->options(DonationType::class),
                SelectFilter::make('donor_id')->label(__('admin.resources.donor.one'))->relationship('donor', 'name'),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageDonations::route('/')];
    }
}
