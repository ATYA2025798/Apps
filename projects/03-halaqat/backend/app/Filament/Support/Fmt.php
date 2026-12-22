<?php

namespace App\Filament\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\HtmlString;

final class Fmt
{
    public static function local(?CarbonInterface $dt, string $format = 'Y-m-d H:i'): string
    {
        return $dt ? $dt->copy()->setTimezone('Asia/Gaza')->format($format) : '-';
    }

    /** Five marks and the number: grade 2 or less turns the pages weak, so it is drawn in the weak colour. */
    public static function grade(int $grade): HtmlString
    {
        $marks = implode('', array_map(fn ($i) => $i <= $grade ? '<i data-on></i>' : '<i></i>', range(1, 5)));

        return new HtmlString('<span class="hq-grade" aria-hidden="true"'.($grade <= 2 ? ' data-weak' : '').'>'.$marks.'</span> '.$grade.'/5');
    }
}
