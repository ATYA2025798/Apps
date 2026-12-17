<?php

namespace App\Filament\Resources\Parts;

use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Parts\Pages\ManageParts;
use App\Filament\Support\MoneyInput;
use App\Models\Part;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PartResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Part::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCpuChip;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    protected static function labelKey(): string
    {
        return 'part';
    }

    protected static function groupKey(): string
    {
        return 'store';
    }

    public static function getNavigationBadge(): ?string
    {
        $n = Part::query()->lowStock()->count();

        return $n > 0 ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(120),
            TextInput::make('sku')->label(__('admin.fields.sku'))->maxLength(40)->unique(ignoreRecord: true)->extraInputAttributes(['dir' => 'ltr']),
            TagsInput::make('compatible_models')->label(__('admin.fields.compatible_models'))->columnSpanFull(),
            MoneyInput::make('cost_price')->required()->visible(fn () => auth()->user()->isOwner()),
            MoneyInput::make('sell_price')->required(),
            TextInput::make('quantity')->label(__('admin.fields.quantity'))->numeric()->integer()->minValue(0)->maxValue(100000)->required()->default(0),
            TextInput::make('min_quantity')->label(__('admin.fields.min_quantity'))->numeric()->integer()->minValue(0)->maxValue(1000)->required()->default(1),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable()->sortable(),
                TextColumn::make('sku')->label(__('admin.fields.sku'))->searchable()->toggleable(),
                TextColumn::make('compatible_models')->label(__('admin.fields.compatible_models'))->badge()->searchable()->toggleable(),
                TextColumn::make('cost_price')->label(__('admin.fields.cost_price'))->formatStateUsing(fn ($state) => Money::format($state))->sortable()
                    ->visible(fn () => auth()->user()->isOwner()),
                TextColumn::make('sell_price')->label(__('admin.fields.sell_price'))->formatStateUsing(fn ($state) => Money::format($state))->sortable(),
                TextColumn::make('quantity')->label(__('admin.fields.stock'))->sortable()->badge()
                    ->color(fn (Part $record) => $record->quantity === 0 ? 'danger' : ($record->isLow() ? 'warning' : 'success')),
                TextColumn::make('usages_sum_quantity')->sum('usages', 'quantity')->label(__('admin.reports.count'))->sortable()->toggleable(),
            ])
            ->filters([
                Filter::make('low')->label(__('admin.widgets.low_stock'))->query(fn (Builder $query) => $query->lowStock()),
            ])
            ->recordActions([
                Action::make('restock')->label('+')->tooltip(__('admin.fields.quantity'))->icon(Heroicon::OutlinedPlus)->color('success')
                    ->authorize(fn (Part $record) => auth()->user()->can('update', $record))
                    ->schema([TextInput::make('add')->label(__('admin.fields.quantity'))->numeric()->integer()->minValue(1)->maxValue(10000)->required()])
                    ->action(fn (Part $record, array $data) => $record->increment('quantity', (int) $data['add'])),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageParts::route('/')];
    }
}
