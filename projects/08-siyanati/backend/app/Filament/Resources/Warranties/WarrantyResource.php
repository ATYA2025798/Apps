<?php

namespace App\Filament\Resources\Warranties;

use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Tickets\TicketResource;
use App\Filament\Resources\Warranties\Pages\ManageWarranties;
use App\Models\Warranty;
use App\Support\Clock;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Created automatically on delivery of a repaired device; the owner may correct the period or wording. */
class WarrantyResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Warranty::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?int $navigationSort = 3;

    protected static function labelKey(): string
    {
        return 'warranty';
    }

    protected static function groupKey(): string
    {
        return 'store';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('days')->label(__('admin.fields.days'))->numeric()->integer()->minValue(1)->maxValue(730)->required(),
            DateTimePicker::make('ends_at')->label(__('admin.fields.ends_at'))->seconds(false)->timezone(Clock::TZ)->required(),
            TextInput::make('covers')->label(__('admin.fields.covers'))->required()->maxLength(500)->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('ends_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['ticket.customer', 'device']))
            ->columns([
                TextColumn::make('ticket.number')->label(__('admin.fields.number'))->searchable()->weight('bold')
                    ->url(fn (Warranty $record) => TicketResource::getUrl('view', ['record' => $record->ticket_id])),
                TextColumn::make('ticket.customer.name')->label(__('admin.fields.customer')),
                TextColumn::make('device.model')->label(__('admin.fields.device'))->formatStateUsing(fn (Warranty $record) => $record->device?->title())
                    ->description(fn (Warranty $record) => $record->device?->imei),
                TextColumn::make('days')->label(__('admin.fields.days'))->sortable(),
                TextColumn::make('covers')->label(__('admin.fields.covers'))->limit(40)->toggleable(),
                TextColumn::make('starts_at')->label(__('admin.fields.starts_at'))->date('Y-m-d', Clock::TZ)->sortable(),
                TextColumn::make('ends_at')->label(__('admin.fields.ends_at'))->date('Y-m-d', Clock::TZ)->sortable(),
                IconColumn::make('active')->label(__('admin.fields.active'))->boolean()->state(fn (Warranty $record) => $record->isActive()),
            ])
            ->filters([
                TernaryFilter::make('active')->label(__('admin.fields.active'))->default(true)
                    ->queries(true: fn (Builder $query) => $query->active(), false: fn (Builder $query) => $query->where('ends_at', '<=', now())),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageWarranties::route('/')];
    }
}
