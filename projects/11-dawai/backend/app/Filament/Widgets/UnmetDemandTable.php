<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\UnmetDemandPage;
use App\Filament\Support\Fmt;
use App\Models\SearchLog;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/** "Most searched and not available" (last 30 days). */
class UnmetDemandTable extends TableWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = ['default' => 1, 'xl' => 5];

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('admin.widgets.unmet'))
            ->headerActions([])
            ->query(fn (): Builder => SearchLog::query()
                ->selectRaw('MIN(id) as id, medicine_id, COUNT(*) as misses')
                ->where('found', false)->whereNotNull('medicine_id')->where('created_at', '>=', now()->subDays(30))
                ->groupBy('medicine_id')->with('medicine'))
            ->defaultSort('misses', 'desc')
            ->paginated([10])
            ->emptyStateHeading(__('admin.reports.no_unmet'))
            ->columns([
                TextColumn::make('medicine.name_ar')->label(__('admin.resources.medicine.one'))->formatStateUsing(fn (SearchLog $r) => Fmt::medicine($r->medicine)),
                TextColumn::make('misses')->label(__('admin.reports.misses'))->weight('bold'),
            ])
            ->recordUrl(fn () => UnmetDemandPage::getUrl());
    }
}
