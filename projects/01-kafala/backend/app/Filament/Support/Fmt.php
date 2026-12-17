<?php

namespace App\Filament\Support;

use App\Enums\Currency;
use Carbon\CarbonInterface;

final class Fmt
{
    public static function money(?int $minor, Currency|string|null $currency): string
    {
        if ($minor === null || $currency === null) {
            return '-';
        }
        $c = $currency instanceof Currency ? $currency : Currency::from($currency);

        return $c->format($minor);
    }

    public static function local(?CarbonInterface $dt, string $format = 'Y-m-d H:i'): string
    {
        return $dt ? $dt->copy()->setTimezone('Asia/Gaza')->format($format) : '-';
    }
}
