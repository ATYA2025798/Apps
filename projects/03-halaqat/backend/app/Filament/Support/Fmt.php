<?php

namespace App\Filament\Support;

use Carbon\CarbonInterface;

final class Fmt
{
    public static function local(?CarbonInterface $dt, string $format = 'Y-m-d H:i'): string
    {
        return $dt ? $dt->copy()->setTimezone('Asia/Gaza')->format($format) : '-';
    }

    public static function stars(?int $grade): string
    {
        return $grade ? str_repeat('★', $grade).str_repeat('☆', 5 - $grade) : '-';
    }
}
