<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;

/** 12-column home page; the widgets choose their own width. */
class Dashboard extends BaseDashboard
{
    private const array LEVANTINE = ['كانون الثاني', 'شباط', 'آذار', 'نيسان', 'أيار', 'حزيران', 'تموز', 'آب', 'أيلول', 'تشرين الأول', 'تشرين الثاني', 'كانون الأول'];

    public function getColumns(): int|array
    {
        return ['default' => 1, 'xl' => 12];
    }

    public function getSubheading(): ?string
    {
        $today = now('Asia/Gaza')->locale(app()->getLocale());

        return app()->getLocale() === 'ar'
            ? $today->isoFormat('dddd D').' '.self::LEVANTINE[$today->month - 1].' '.$today->year
            : $today->isoFormat('dddd D MMMM YYYY');
    }
}
