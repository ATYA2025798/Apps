<?php

namespace App\Filament\Resources\Products\Pages;

use App\Actions\Products\ImportProductsCsv;
use App\Enums\StockReason;
use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use App\Models\StockMovement;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;

class ManageProducts extends ManageRecords
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->after(function (Product $record) {
                // opening stock is logged as a count adjustment so Σ movements = stock
                if ($record->stock_milli !== 0) {
                    StockMovement::query()->create(['shop_id' => $record->shop_id, 'product_id' => $record->id,
                        'qty_milli' => $record->stock_milli, 'reason' => StockReason::Adjust, 'user_id' => auth()->id(),
                        'note' => __('admin.fields.opening_stock')]);
                }
            }),
            Action::make('import')->label(__('admin.actions.import_csv'))->icon(Heroicon::OutlinedArrowUpTray)->color('gray')
                ->modalDescription(__('admin.messages.import_help'))
                ->schema([FileUpload::make('file')->label('CSV')->disk('local')->directory('imports')
                    ->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel'])->required()])
                ->action(function (array $data) {
                    $res = app(ImportProductsCsv::class)->handle(auth()->user(), Storage::disk('local')->path($data['file']));
                    Storage::disk('local')->delete($data['file']);
                    Notification::make()->title(__('admin.messages.imported', ['created' => $res['created'], 'updated' => $res['updated']]))
                        ->body($res['errors'] ? implode("\n", array_slice($res['errors'], 0, 10)) : null)
                        ->{$res['errors'] ? 'warning' : 'success'}()->persistent()->send();
                }),
            Action::make('template')->label(__('admin.actions.csv_template'))->icon(Heroicon::OutlinedDocumentArrowDown)->color('gray')
                ->action(fn () => response()->streamDownload(function () {
                    echo "\xEF\xBB\xBF".implode(',', ImportProductsCsv::HEADER)."\n";
                    echo "حليب طازج 1 لتر,2000000000008,ألبان,piece,6.50,5.00,24,6,0\n";
                    echo "بندورة (بالكيلو),,خضار,kg,5.00,3.50,40,5,1\n";
                }, 'dukkani-products-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8'])),
        ];
    }
}
