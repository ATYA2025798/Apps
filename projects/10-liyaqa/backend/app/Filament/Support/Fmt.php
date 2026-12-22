<?php

namespace App\Filament\Support;

use App\Enums\Currency;
use Carbon\CarbonInterface;

final class Fmt
{
    /** "1,200 ₪": no empty decimals, and the sign stays on the same side in both languages. */
    public static function money(?int $minor, Currency|string|null $currency): string
    {
        if ($minor === null || $currency === null) {
            return '-';
        }
        $c = $currency instanceof Currency ? $currency : Currency::from($currency);
        $decimals = $minor % $c->minorUnit() === 0 ? 0 : ($c === Currency::JOD ? 3 : 2);

        return "\u{2066}".number_format($minor / $c->minorUnit(), $decimals).' '.$c->symbol()."\u{2069}";
    }

    /** The same for the Arabic PDFs: their font has no ₪, and mPDF knows the older direction marks only. */
    public static function plain(Currency $currency, int $minor): string
    {
        if ($currency === Currency::ILS) {
            return str_replace(["\u{2066}", "\u{2069}", '₪'], ['', '', 'شيكل'], self::money($minor, $currency));
        }

        return str_replace(["\u{2066}", "\u{2069}"], ["\u{202A}", "\u{202C}"], self::money($minor, $currency));
    }

    public static function local(?CarbonInterface $dt, string $format = 'Y-m-d H:i'): string
    {
        return $dt ? $dt->copy()->setTimezone('Asia/Gaza')->format($format) : '-';
    }
}
