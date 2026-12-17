<?php

namespace App\Filament\Pages;

use App\Models\Circle;
use App\Queries\CircleReport;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Circle report for a period, with PDF download (route report.circle.pdf). */
class Reports extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.reports';

    public ?int $circleId = null;

    public string $from = '';

    public string $to = '';

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.reports');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.reports.circle_report');
    }

    public function getTitle(): string
    {
        return __('admin.reports.circle_report');
    }

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->canAccessPanel(filament()->getPanel('admin'));
    }

    public function mount(): void
    {
        $this->circleId = $this->circles()->keys()->first();
        $this->from = today('Asia/Gaza')->subDays(29)->toDateString();
        $this->to = today('Asia/Gaza')->toDateString();
    }

    /** @return Collection<int, string> */
    public function circles()
    {
        return Circle::query()->visibleTo(auth()->user())->orderBy('name')->pluck('name', 'id');
    }

    protected function getViewData(): array
    {
        $circle = $this->circleId ? Circle::query()->visibleTo(auth()->user())->find($this->circleId) : null;
        $valid = $circle && strtotime($this->from) && strtotime($this->to) && $this->from <= $this->to;

        return [
            'circles' => $this->circles(),
            'report' => $valid ? app(CircleReport::class)->build($circle, Carbon::parse($this->from), Carbon::parse($this->to)) : null,
            'pdfUrl' => $valid ? route('report.circle.pdf', ['circle' => $circle->id, 'from' => $this->from, 'to' => $this->to]) : null,
        ];
    }
}
