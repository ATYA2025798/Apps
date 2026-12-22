<?php

namespace App\Filament\Resources\Batches;

use App\Actions\Batches\AdvanceBatch;
use App\Actions\Inventory\RecordInventoryMovement;
use App\Enums\BatchStatus;
use App\Enums\MovementSource;
use App\Enums\MovementType;
use App\Exceptions\BusinessRuleException;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Batches\Pages\CreateCookingBatch;
use App\Filament\Resources\Batches\Pages\EditCookingBatch;
use App\Filament\Resources\Batches\Pages\ListCookingBatches;
use App\Filament\Resources\Batches\Pages\ViewCookingBatch;
use App\Filament\Resources\Batches\RelationManagers\ClaimsRelationManager;
use App\Filament\Support\Fmt;
use App\Models\BatchAllocation;
use App\Models\CookingBatch;
use App\Models\DistributionPoint;
use App\Models\InventoryItem;
use App\Queries\PointNeeds;
use App\Support\BatchStats;
use App\Support\Qty;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CookingBatchResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = CookingBatch::class;

    protected static ?string $slug = 'cooking-batches';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFire;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'dish';

    protected static function labelKey(): string
    {
        return 'batch';
    }

    protected static function groupKey(): string
    {
        return 'distribution';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('admin.sections.batch'))->columns(2)->schema([
                DatePicker::make('date')->label(__('admin.fields.date'))->required()->default(now('Asia/Gaza')->toDateString()),
                TextInput::make('dish')->label(__('admin.fields.dish'))->required()->maxLength(255),
                TextInput::make('portions_cooked')->label(__('admin.fields.portions_cooked'))->numeric()->integer()->minValue(1)->maxValue(100000)->required(),
                TextInput::make('total_cost')->label(__('admin.fields.total_cost_ils'))->numeric()->minValue(0)->default(0)
                    ->suffix('₪')->required(),
                FileUpload::make('photos')->label(__('admin.fields.photos'))->image()->multiple()->maxFiles(6)->maxSize(4096)
                    ->disk('public')->directory('batches')->visibility('public')->reorderable()->columnSpanFull(),
                Textarea::make('notes')->label(__('admin.fields.notes'))->columnSpanFull(),
            ]),
            Section::make(__('admin.sections.allocations'))->description(__('admin.sections.allocations_desc'))->schema([
                Repeater::make('allocations_input')->hiddenLabel()->defaultItems(0)->columns(2)
                    ->addActionLabel(__('admin.actions.add_point'))
                    ->schema([
                        Select::make('point_id')->label(__('admin.fields.point'))->required()->distinct()
                            ->options(function () {
                                $needs = app(PointNeeds::class)->portions();

                                return DistributionPoint::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')
                                    ->map(fn (string $name, int $id) => __('admin.fields.point_needs', ['point' => $name, 'n' => $needs[$id] ?? 0]));
                            }),
                        TextInput::make('portions')->label(__('admin.fields.portions'))->numeric()->integer()->minValue(1)->required(),
                    ]),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('admin.sections.batch'))->columns(4)->columnSpanFull()->schema([
                TextEntry::make('date')->label(__('admin.fields.date'))->date('Y-m-d'),
                TextEntry::make('dish')->label(__('admin.fields.dish')),
                TextEntry::make('status')->label(__('admin.fields.status'))->badge(),
                TextEntry::make('creator.name')->label(__('admin.fields.created_by'))->placeholder('-'),
                TextEntry::make('portions_cooked')->label(__('admin.fields.portions_cooked')),
                TextEntry::make('distributed')->label(__('admin.fields.portions_distributed'))
                    ->state(fn (CookingBatch $record) => BatchStats::for($record)->distributed),
                TextEntry::make('remaining')->label(__('admin.fields.portions_remaining'))
                    ->state(fn (CookingBatch $record) => BatchStats::for($record)->remaining),
                TextEntry::make('cpp')->label(__('admin.fields.cost_per_portion'))
                    ->state(fn (CookingBatch $record) => Fmt::money(BatchStats::for($record)->costPerPortionMinor, 'ILS')),
                TextEntry::make('total_cost_minor')->label(__('admin.fields.total_cost'))->formatStateUsing(fn ($state) => Fmt::money((int) $state, 'ILS')),
                TextEntry::make('closed_at')->label(__('admin.fields.closed_at'))->formatStateUsing(fn ($state) => Fmt::local($state))->placeholder('-'),
                TextEntry::make('notes')->label(__('admin.fields.notes'))->placeholder('-')->columnSpan(2),
            ]),
            Section::make(__('admin.sections.allocations'))->columnSpanFull()->schema([
                RepeatableEntry::make('allocations')->hiddenLabel()->table([
                    TableColumn::make(__('admin.fields.point')), TableColumn::make(__('admin.fields.allocated')),
                    TableColumn::make(__('admin.fields.portions_distributed')), TableColumn::make(__('admin.fields.portions_remaining')),
                ])->schema([
                    TextEntry::make('point.name')->label(__('admin.fields.point')),
                    TextEntry::make('portions')->label(__('admin.fields.allocated')),
                    TextEntry::make('given')->label(__('admin.fields.portions_distributed'))
                        ->state(fn (BatchAllocation $record) => $record->batch->distributedPortions($record->point_id)),
                    TextEntry::make('left')->label(__('admin.fields.portions_remaining'))
                        ->state(fn (BatchAllocation $record) => max(0, $record->portions - $record->batch->distributedPortions($record->point_id))),
                ]),
            ]),
            Section::make(__('admin.fields.photos'))->columnSpanFull()->collapsible()
                ->visible(fn (CookingBatch $record) => ! empty($record->photos))
                ->schema([ImageEntry::make('photos')->hiddenLabel()->disk('public')->imageHeight(120)]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('date', 'desc')
            ->columns([
                TextColumn::make('date')->label(__('admin.fields.date'))->date('Y-m-d')->sortable(),
                TextColumn::make('dish')->label(__('admin.fields.dish'))->searchable(),
                TextColumn::make('status')->label(__('admin.fields.status'))->badge(),
                TextColumn::make('portions_cooked')->label(__('admin.fields.portions_cooked'))->sortable(),
                TextColumn::make('distributed')->label(__('admin.fields.portions_distributed'))
                    ->state(fn (CookingBatch $record) => $record->status === BatchStatus::Closed ? $record->portions_distributed : $record->distributedPortions()),
                TextColumn::make('cpp')->label(__('admin.fields.cost_per_portion'))
                    ->state(fn (CookingBatch $record) => Fmt::money(BatchStats::costPerPortion($record->total_cost_minor, $record->portions_cooked), 'ILS')),
                TextColumn::make('allocations_count')->counts('allocations')->label(__('admin.resources.point.many')),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('admin.fields.status'))->options(BatchStatus::class),
                Filter::make('last_30')->label(__('admin.filters.last_30_days'))
                    ->query(fn (Builder $q) => $q->where('date', '>=', now()->subDays(30)->toDateString())),
            ])
            ->recordActions([ViewAction::make(), EditAction::make()->visible(fn (CookingBatch $record) => $record->status !== BatchStatus::Closed)]);
    }

    /** Header action on the view page: move to the next status (with confirmation). */
    public static function advanceAction(): Action
    {
        return Action::make('advance')
            ->visible(fn (CookingBatch $record) => $record->status->next() !== null)
            ->label(fn (CookingBatch $record) => __('admin.actions.advance_to', ['status' => $record->status->next()?->label()]))
            ->icon(Heroicon::OutlinedArrowLeftCircle)
            ->color(fn (CookingBatch $record) => $record->status->next() === BatchStatus::Closed ? 'success' : 'primary')
            ->requiresConfirmation()
            ->modalDescription(fn (CookingBatch $record) => $record->status->next() === BatchStatus::Closed ? __('admin.messages.close_batch_desc') : static::hiddenBatchWarning($record))
            ->action(function (CookingBatch $record) {
                try {
                    app(AdvanceBatch::class)->handle($record, $record->status->next());
                    Notification::make()->title(__('admin.messages.saved'))->success()->send();
                } catch (BusinessRuleException $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();
                }
            });
    }

    /** The phones show one batch per point, the newest: say which one disappears from them. */
    private static function hiddenBatchWarning(CookingBatch $record): ?string
    {
        if ($record->status->next() !== BatchStatus::Distributing) {
            return null;
        }
        $open = CookingBatch::query()->open()->whereKeyNot($record->id)
            ->whereHas('allocations', fn (Builder $q) => $q->whereIn('point_id', $record->allocations()->select('point_id')))->first();

        return $open ? __('admin.messages.other_batch_open', ['dish' => $open->dish, 'date' => $open->date->toDateString()]) : null;
    }

    /** Header action: consume raw materials from inventory for this batch. */
    public static function consumeAction(): Action
    {
        return Action::make('consume')->label(__('admin.actions.consume_stock'))->icon(Heroicon::OutlinedArchiveBoxArrowDown)->color('gray')
            ->schema([
                Select::make('item_id')->label(__('admin.resources.item.one'))->required()->searchable()
                    ->options(fn () => InventoryItem::query()->orderBy('name')->get()
                        ->mapWithKeys(fn (InventoryItem $i) => [$i->id => $i->name.' ('.Qty::display($i->quantity).' '.$i->unit.')'])),
                TextInput::make('quantity')->label(__('admin.fields.quantity'))->numeric()->minValue(0.001)->required(),
                TextInput::make('note')->label(__('admin.fields.notes'))->maxLength(255),
            ])
            ->action(function (CookingBatch $record, array $data) {
                try {
                    app(RecordInventoryMovement::class)->handle($data + [
                        'type' => MovementType::Out, 'source' => MovementSource::BatchUsage, 'batch_id' => $record->id,
                    ]);
                    Notification::make()->title(__('admin.messages.saved'))->success()->send();
                } catch (BusinessRuleException $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();
                }
            });
    }

    public static function getRelations(): array
    {
        return [ClaimsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCookingBatches::route('/'),
            'create' => CreateCookingBatch::route('/create'),
            'view' => ViewCookingBatch::route('/{record}'),
            'edit' => EditCookingBatch::route('/{record}/edit'),
        ];
    }
}
