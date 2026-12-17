<?php

namespace App\Filament\Resources\Meters;

use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Meters\Pages\ListMeters;
use App\Models\Meter;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

/** Meters are installed with the subscriber and replaced from the subscriber page (admin); this list is for lookup. */
class MeterResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Meter::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCpuChip;

    protected static ?int $navigationSort = 3;

    protected static function labelKey(): string
    {
        return 'meter';
    }

    protected static function groupKey(): string
    {
        return 'network';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with('subscriber')->withCount('readings'))
            ->columns([
                TextColumn::make('serial')->label(__('admin.fields.meter_serial'))->searchable(),
                TextColumn::make('subscriber.name')->label(__('admin.fields.subscriber'))->searchable()
                    ->description(fn (Meter $m) => $m->subscriber?->account_no),
                TextColumn::make('start_reading')->label(__('admin.fields.start_reading')),
                TextColumn::make('digits')->label(__('admin.fields.digits')),
                TextColumn::make('readings_count')->label(__('admin.resources.meter_reading.many')),
                TextColumn::make('installed_at')->label(__('admin.fields.installed_at'))->date('Y-m-d'),
                TextColumn::make('removed_at')->label(__('admin.fields.removed_at'))->date('Y-m-d')->placeholder(__('admin.placeholders.in_service')),
            ])
            ->filters([
                TernaryFilter::make('removed_at')->label(__('admin.fields.removed_at'))->nullable()
                    ->trueLabel(__('admin.placeholders.removed'))->falseLabel(__('admin.placeholders.in_service')),
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ListMeters::route('/')];
    }
}
