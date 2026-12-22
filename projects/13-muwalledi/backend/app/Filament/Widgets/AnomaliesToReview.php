<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\MeterReadings\MeterReadingResource;
use App\Filament\Support\Fmt;
use App\Models\MeterReading;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class AnomaliesToReview extends TableWidget
{
    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->isStaff() && MeterReading::query()->needsReview()->exists();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(fn () => __('admin.widgets.anomalies_n', ['n' => MeterReading::query()->needsReview()->count()]))
            ->description(__('admin.widgets.anomalies_desc'))
            ->query(MeterReading::query()->needsReview()->with(['subscriber', 'collector'])->latest('read_at'))
            ->paginated([5])
            ->columns([
                ImageColumn::make('photo_path')->label(__('admin.fields.photo'))->disk('public')->square()->imageHeight(40),
                TextColumn::make('read_at')->label(__('admin.fields.read_at'))->formatStateUsing(fn (MeterReading $r) => Fmt::local($r->read_at)),
                TextColumn::make('subscriber.name')->label(__('admin.fields.subscriber'))->description(fn (MeterReading $r) => $r->subscriber?->account_no),
                TextColumn::make('consumption')->label(__('admin.fields.consumption'))->suffix(' kWh'),
                TextColumn::make('flag')->label(__('admin.fields.flag'))->badge(),
                TextColumn::make('collector.name')->label(__('admin.fields.collector'))->placeholder('-'),
            ])
            ->recordActions([MeterReadingResource::reviewAction()]);
    }
}
