<?php

namespace App\Filament\Resources\Inventory;

use App\Actions\Inventory\RecordInventoryMovement;
use App\Enums\Currency;
use App\Enums\MovementSource;
use App\Enums\MovementType;
use App\Exceptions\BusinessRuleException;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Inventory\Pages\ManageInventoryItems;
use App\Filament\Resources\Movements\InventoryMovementResource;
use App\Models\InventoryItem;
use App\Support\Money;
use App\Support\Qty;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class InventoryItemResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = InventoryItem::class;

    protected static ?string $slug = 'inventory';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    protected static function labelKey(): string
    {
        return 'item';
    }

    protected static function groupKey(): string
    {
        return 'kitchen';
    }

    public static function getNavigationBadge(): ?string
    {
        $low = InventoryItem::query()->low()->count();

        return $low ? (string) $low : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function form(Schema $schema): Schema
    {
        // Quantity is never edited directly: it changes only through movements (ledger).
        return $schema->components([
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(255),
            TextInput::make('unit')->label(__('admin.fields.unit'))->required()->maxLength(20)->placeholder('كغ'),
            TextInput::make('alert_threshold')->label(__('admin.fields.alert_threshold'))->numeric()->minValue(0)->default(0)->required(),
        ])->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable()->sortable(),
                TextColumn::make('quantity')->label(__('admin.fields.quantity'))->sortable()
                    ->formatStateUsing(fn (InventoryItem $record) => Qty::display($record->quantity).' '.$record->unit)
                    ->badge()->color(fn (InventoryItem $record) => $record->isLow() ? 'danger' : 'success'),
                TextColumn::make('alert_threshold')->label(__('admin.fields.alert_threshold'))
                    ->formatStateUsing(fn (InventoryItem $record) => Qty::display($record->alert_threshold).' '.$record->unit),
                TextColumn::make('updated_at')->label(__('admin.fields.updated_at'))->since(),
            ])
            ->filters([
                Filter::make('low')->label(__('admin.filters.low_stock'))->query(fn (Builder $q) => $q->low()),
            ])
            ->recordActions([
                static::movementAction(),
                Action::make('history')->label(__('admin.actions.history'))->icon(Heroicon::OutlinedClock)->color('gray')
                    ->url(fn (InventoryItem $record) => InventoryMovementResource::getUrl('index', ['filters' => ['item_id' => ['value' => $record->id]]])),
                ActionGroup::make([EditAction::make(), DeleteAction::make()]),
            ]);
    }

    public static function movementAction(): Action
    {
        return Action::make('movement')->label(__('admin.actions.add_movement'))->icon(Heroicon::OutlinedArrowsUpDown)
            ->schema([
                Select::make('source')->label(__('admin.fields.source'))->required()->live()
                    ->options([
                        MovementSource::Purchase->value => MovementSource::Purchase->label(),
                        MovementSource::Adjustment->value.':in' => MovementSource::Adjustment->label().' (+)',
                        MovementSource::Adjustment->value.':out' => MovementSource::Adjustment->label().' (−)',
                    ]),
                TextInput::make('quantity')->label(__('admin.fields.quantity'))->numeric()->minValue(0.001)->required(),
                TextInput::make('unit_cost')->label(__('admin.fields.unit_cost_ils'))->numeric()->minValue(0)->suffix('₪')
                    ->visible(fn (Get $get) => $get('source') === MovementSource::Purchase->value),
                TextInput::make('note')->label(__('admin.fields.notes'))->maxLength(255),
            ])
            ->action(function (InventoryItem $record, array $data) {
                [$source, $dir] = array_pad(explode(':', $data['source']), 2, 'in');
                try {
                    app(RecordInventoryMovement::class)->handle([
                        'item_id' => $record->id,
                        'type' => $dir === 'out' ? MovementType::Out : MovementType::In,
                        'source' => $source,
                        'quantity' => $data['quantity'],
                        'unit_cost_minor' => filled($data['unit_cost'] ?? null) ? Money::parse((string) $data['unit_cost'], Currency::ILS) : null,
                        'note' => $data['note'] ?? null,
                    ]);
                    Notification::make()->title(__('admin.messages.saved'))->success()->send();
                } catch (BusinessRuleException $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();
                }
            });
    }

    public static function getPages(): array
    {
        return ['index' => ManageInventoryItems::route('/')];
    }
}
