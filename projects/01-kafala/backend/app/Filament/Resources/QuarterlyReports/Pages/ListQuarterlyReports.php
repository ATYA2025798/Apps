<?php

namespace App\Filament\Resources\QuarterlyReports\Pages;

use App\Filament\Resources\QuarterlyReports\QuarterlyReportResource;
use App\Jobs\GenerateQuarterlyReports;
use App\Support\Period;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListQuarterlyReports extends ListRecords
{
    protected static string $resource = QuarterlyReportResource::class;

    protected function getHeaderActions(): array
    {
        $quarters = collect(range(0, 4))->map(fn ($i) => Period::quarter(now('Asia/Gaza')->subMonths($i * 3)))->unique()->values();

        return [
            Action::make('generate')->label(__('admin.actions.generate_reports'))->icon('heroicon-o-arrow-path')
                ->schema([
                    Select::make('quarter')->label(__('admin.fields.period'))
                        ->options($quarters->mapWithKeys(fn ($q) => [$q => $q]))->default($quarters->first())->required(),
                ])
                ->action(function (array $data) {
                    $count = app()->call([new GenerateQuarterlyReports($data['quarter']), 'handle']);
                    Notification::make()->title(__('admin.messages.reports_generated', ['count' => $count]))->success()->send();
                }),
        ];
    }
}
