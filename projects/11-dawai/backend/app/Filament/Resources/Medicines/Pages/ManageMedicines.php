<?php

namespace App\Filament\Resources\Medicines\Pages;

use App\Actions\Catalog\ImportMedicinesCsv;
use App\Filament\Resources\Medicines\MedicineResource;
use App\Models\Medicine;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;

class ManageMedicines extends ManageRecords
{
    protected static string $resource = MedicineResource::class;

    protected function getHeaderActions(): array
    {
        $admin = fn () => (bool) auth()->user()?->can('create', Medicine::class);

        return [
            CreateAction::make(),
            Action::make('import')->label(__('admin.actions.import_csv'))->icon(Heroicon::OutlinedArrowUpTray)->color('gray')->visible($admin)
                ->modalDescription(__('admin.messages.import_help'))
                ->schema([FileUpload::make('file')->label('CSV')->disk('local')->directory('imports')
                    ->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel'])->required()])
                ->action(function (array $data) {
                    $res = app(ImportMedicinesCsv::class)->handle(Storage::disk('local')->path($data['file']));
                    Storage::disk('local')->delete($data['file']);
                    Notification::make()->title(__('dawai.import.done', ['created' => $res['created'], 'updated' => $res['updated'], 'skipped' => $res['skipped']]))
                        ->body($res['errors'] ? implode("\n", array_slice($res['errors'], 0, 10)) : null)
                        ->{$res['errors'] ? 'warning' : 'success'}()->persistent()->send();
                }),
            Action::make('template')->label(__('admin.actions.csv_template'))->icon(Heroicon::OutlinedDocumentArrowDown)->color('gray')->visible($admin)
                ->action(fn () => response()->streamDownload(function () {
                    echo "\xEF\xBB\xBF".implode(',', ImportMedicinesCsv::HEADER)."\n";
                    echo "سيفاليكس,Sifalex,Paracetamol,باراسيتامول,500 mg,tablet,20 قرص,2000000000017,0,0\n";
                    echo "جلوكونار,Gluconar,Metformin,ميتفورمين,850 mg,tablet,30 قرص,,1,1\n";
                }, 'dawai-medicines-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8'])),
        ];
    }
}
