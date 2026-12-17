<?php

namespace App\Filament\Resources\Allocations;

use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\ScopesToUser;
use App\Filament\Resources\Allocations\Pages\ListAllocations;
use App\Filament\Resources\Cases\CaseFileResource;
use App\Models\Allocation;
use App\Models\Partner;
use App\Support\Money;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Read-only ledger of partner allocations (recorded from a case with "Allocate funding"). */
class AllocationResource extends Resource
{
    use LocalizedResource, ScopesToUser;

    protected static ?string $model = Allocation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?int $navigationSort = 40;

    protected static function labelKey(): string
    {
        return 'allocation';
    }

    protected static function groupKey(): string
    {
        return 'cases';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('allocated_on', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['partner', 'case', 'creator']))
            ->columns([
                TextColumn::make('allocated_on')->label(__('admin.fields.date'))->date('Y-m-d')->sortable(),
                TextColumn::make('partner.name')->label(__('admin.fields.partner'))->weight('bold'),
                TextColumn::make('case.file_number')->label(__('admin.fields.file_number'))
                    ->url(fn (Allocation $a) => CaseFileResource::getUrl('view', ['record' => $a->case_id])),
                TextColumn::make('amount')->label(__('admin.fields.amount'))->sortable()->formatStateUsing(fn ($state) => Money::format((int) $state))
                    ->summarize(Sum::make()->formatStateUsing(fn ($state) => Money::format((int) $state))),
                TextColumn::make('creator.name')->label(__('admin.fields.by'))->toggleable(),
            ])
            ->filters([
                SelectFilter::make('partner_id')->label(__('admin.fields.partner'))->visible(fn () => ! auth()->user()->isPartner())
                    ->options(fn () => Partner::query()->orderBy('name')->pluck('name', 'id')),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListAllocations::route('/')];
    }
}
