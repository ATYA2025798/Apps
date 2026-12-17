<?php

namespace App\Filament\Resources\Expenses;

use App\Enums\ExpenseCategory;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Expenses\Pages\ManageExpenses;
use App\Filament\Support\Fmt;
use App\Models\Expense;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ExpenseResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Expense::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static ?int $navigationSort = 2;

    protected static function labelKey(): string
    {
        return 'expense';
    }

    protected static function groupKey(): string
    {
        return 'costs';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('category')->label(__('admin.fields.category'))->options(ExpenseCategory::class)->required(),
            Select::make('power_source_id')->label(__('admin.fields.power_source'))->relationship('powerSource', 'name')->preload()
                ->placeholder(__('admin.placeholders.shared'))->helperText(__('admin.help.shared_expense')),
            Fmt::moneyInput('amount_minor', __('admin.fields.amount'))->required(),
            DatePicker::make('spent_on')->label(__('admin.fields.date'))->required()->default(now(config('muwalledi.display_timezone'))->toDateString()),
            TextInput::make('description')->label(__('admin.fields.description'))->maxLength(190)->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('spent_on', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with('powerSource'))
            ->columns([
                TextColumn::make('spent_on')->label(__('admin.fields.date'))->date('Y-m-d')->sortable(),
                TextColumn::make('category')->label(__('admin.fields.category'))->badge(),
                TextColumn::make('powerSource.name')->label(__('admin.fields.power_source'))->placeholder(__('admin.placeholders.shared')),
                TextColumn::make('amount_minor')->label(__('admin.fields.amount'))->formatStateUsing(fn ($state) => Fmt::money($state))
                    ->summarize(Sum::make()->label('')->formatStateUsing(fn ($state) => Fmt::money((int) $state))),
                TextColumn::make('description')->label(__('admin.fields.description'))->placeholder('-')->wrap(),
            ])
            ->filters([
                SelectFilter::make('category')->label(__('admin.fields.category'))->options(ExpenseCategory::class),
                SelectFilter::make('power_source_id')->label(__('admin.fields.power_source'))->relationship('powerSource', 'name'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageExpenses::route('/')];
    }
}
