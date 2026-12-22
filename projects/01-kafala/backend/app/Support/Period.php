<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final class Period
{
    public static function isValidMonth(string $month): bool
    {
        return (bool) preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month);
    }

    public static function month(CarbonInterface $date): string
    {
        return $date->format('Y-m');
    }

    public static function currentMonth(): string
    {
        return now('Asia/Gaza')->format('Y-m');
    }

    public static function startOfMonth(string $month): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m', $month);
    }

    /** "2026-Q4" for a date. */
    public static function quarter(CarbonInterface $date): string
    {
        return $date->format('Y').'-Q'.(int) ceil($date->month / 3);
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} first day and last day of quarter */
    public static function quarterBounds(string $quarter): array
    {
        [$year, $q] = explode('-Q', $quarter);
        $start = CarbonImmutable::create((int) $year, ((int) $q - 1) * 3 + 1, 1)->startOfDay();

        return [$start, $start->addMonths(3)->subDay()->endOfDay()];
    }

    /** @return list<string> months (YYYY-MM) inside a quarter */
    public static function monthsOfQuarter(string $quarter): array
    {
        [$start] = self::quarterBounds($quarter);

        return [$start->format('Y-m'), $start->addMonth()->format('Y-m'), $start->addMonths(2)->format('Y-m')];
    }

    /** Month name in the current language: Levantine names in Arabic, plain English otherwise. */
    public static function label(string $month): string
    {
        return app()->getLocale() === 'ar' ? self::arabicMonth($month) : self::startOfMonth($month)->format('F Y');
    }

    public static function arabicMonth(string $month): string
    {
        $names = [1 => 'كانون الثاني', 'شباط', 'آذار', 'نيسان', 'أيار', 'حزيران', 'تموز', 'آب', 'أيلول', 'تشرين الأول', 'تشرين الثاني', 'كانون الأول'];
        $d = self::startOfMonth($month);

        return $names[$d->month].' '.$d->year;
    }
}
