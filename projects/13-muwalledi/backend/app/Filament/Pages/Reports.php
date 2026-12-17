<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Models\Subscriber;
use App\Queries\ProfitReport;
use App\Support\LocalTime;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;

/** Revenue / cost / profit per source and period, cost per kWh, top debtors, consumption by line. */
class Reports extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.reports';

    public string $from = '';

    public string $to = '';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('view-reports');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.billing');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.reports.title');
    }

    public function getTitle(): string
    {
        return __('admin.reports.title');
    }

    public function mount(): void
    {
        $this->last4Weeks();
    }

    public function last4Weeks(): void
    {
        $this->to = LocalTime::today()->toDateString();
        $this->from = LocalTime::today()->subDays(27)->toDateString();
    }

    public function thisMonth(): void
    {
        $this->from = LocalTime::today()->startOfMonth()->toDateString();
        $this->to = LocalTime::today()->toDateString();
    }

    public function lastMonth(): void
    {
        $m = LocalTime::today()->subMonthNoOverflow();
        $this->from = $m->startOfMonth()->toDateString();
        $this->to = $m->endOfMonth()->toDateString();
    }

    /** @return array<string, mixed> */
    public function getReport(): array
    {
        [$from, $to] = $this->range();
        $r = app(ProfitReport::class);

        return [
            'from' => $from, 'to' => $to,
            'profit' => $r->run($from, $to),
            'byLine' => $r->consumptionByLine($from, $to),
            'debtors' => Subscriber::query()->select('subscribers.*')->withBalance()->with('line')
                ->orderByDesc('balance_minor')->limit(10)->get()->filter(fn ($s) => $s->balance_minor > 0),
            'cap' => Setting::int('official_cap_per_kwh'),
            'pdf' => route('docs.profit', ['from' => $from, 'to' => $to]),
        ];
    }

    /** @return array{0:string,1:string} */
    private function range(): array
    {
        $valid = fn (string $d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) ? Carbon::parse($d)->toDateString() : LocalTime::today()->toDateString();
        $from = $valid($this->from);
        $to = $valid($this->to);

        return $to < $from ? [$to, $from] : [$from, $to];
    }
}
