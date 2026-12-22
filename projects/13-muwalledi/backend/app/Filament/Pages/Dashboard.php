<?php

namespace App\Filament\Pages;

use App\Support\LocalTime;
use Filament\Pages\Dashboard as BaseDashboard;

/** 12-column home page: the network and the money first, then the work that waits for a decision. */
class Dashboard extends BaseDashboard
{
    public function getColumns(): int|array
    {
        return ['default' => 1, 'xl' => 12];
    }

    public function getSubheading(): ?string
    {
        return LocalTime::today()->locale(app()->getLocale())->isoFormat('dddd D MMMM YYYY');
    }
}
