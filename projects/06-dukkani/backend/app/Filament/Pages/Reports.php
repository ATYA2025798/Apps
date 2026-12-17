<?php

namespace App\Filament\Pages;

use App\Http\Controllers\Web\ReportExportController;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;

/** Daily / monthly report with PDF and Excel export (owner only). */
class Reports extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.pages.reports';

    public string $from = '';

    public string $to = '';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('view-reports');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.daily');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.report.title');
    }

    public function getTitle(): string
    {
        return __('admin.report.title');
    }

    public function mount(): void
    {
        $this->from = $this->to = now('Asia/Gaza')->toDateString();
    }

    public function today(): void
    {
        $this->from = $this->to = now('Asia/Gaza')->toDateString();
    }

    public function thisMonth(): void
    {
        $this->from = now('Asia/Gaza')->startOfMonth()->toDateString();
        $this->to = now('Asia/Gaza')->toDateString();
    }

    public function lastMonth(): void
    {
        $m = now('Asia/Gaza')->subMonthNoOverflow();
        $this->from = $m->copy()->startOfMonth()->toDateString();
        $this->to = $m->copy()->endOfMonth()->toDateString();
    }

    /** @return array<string, mixed> */
    public function getReport(): array
    {
        $from = $this->validDate($this->from);
        $to = $this->validDate($this->to);
        if ($to < $from) {
            [$from, $to] = [$to, $from];
        }

        return ReportExportController::data(auth()->user()->shop_id, $from, $to);
    }

    private function validDate(string $d): string
    {
        try {
            return Carbon::createFromFormat('Y-m-d', $d)->toDateString();
        } catch (\Throwable) {
            return now('Asia/Gaza')->toDateString();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('pdf')->label('PDF')->icon(Heroicon::OutlinedDocumentArrowDown)
                ->url(fn () => route('exports.report.pdf', ['from' => $this->from, 'to' => $this->to])),
            Action::make('xlsx')->label('Excel')->icon(Heroicon::OutlinedTableCells)->color('success')
                ->url(fn () => route('exports.report.xlsx', ['from' => $this->from, 'to' => $this->to])),
        ];
    }
}
