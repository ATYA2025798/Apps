<?php

namespace App\Filament\Pages;

use App\Support\Period;
use Filament\Pages\Dashboard as BaseDashboard;

/** 12-column home page: the month's journey first, then the work that waits for a decision, then the money. */
class Dashboard extends BaseDashboard
{
    public function getColumns(): int|array
    {
        return ['default' => 1, 'xl' => 12];
    }

    public function getSubheading(): ?string
    {
        $today = now('Asia/Gaza')->locale(app()->getLocale());

        return $today->isoFormat('dddd D').' '.Period::label($today->format('Y-m'));
    }
}
