<?php

namespace App\Support;

use App\Enums\Currency;

final class Money
{
    /**
     * Convert an amount in minor units of $from into ILS agorot using a decimal rate
     * (1 major $from = $rate ILS). Integer math with half-up rounding, no floats on money.
     */
    public static function toIlsMinor(int $amountMinor, Currency $from, string $rate): int
    {
        $rateMicro = self::decimalToMicro($rate);
        $numerator = $amountMinor * $rateMicro * 100;
        $denominator = $from->minorUnit() * 1_000_000;

        return intdiv($numerator + intdiv($denominator, 2), $denominator);
    }

    /** Inverse of toIlsMinor: ILS agorot → minor units of $to at $rate (1 major $to = $rate ILS). */
    public static function fromIlsMinor(int $ilsMinor, Currency $to, string $rate): int
    {
        $rateMicro = self::decimalToMicro($rate);
        $numerator = $ilsMinor * $to->minorUnit() * 1_000_000;
        $denominator = 100 * max(1, $rateMicro);

        return intdiv($numerator + intdiv($denominator, 2), $denominator);
    }

    public static function decimalToMicro(string $rate): int
    {
        if (! preg_match('/^\d+(\.\d+)?$/', $rate)) {
            throw new \InvalidArgumentException("Invalid rate [$rate]");
        }
        [$int, $frac] = array_pad(explode('.', $rate, 2), 2, '');
        $frac = substr(str_pad($frac, 6, '0'), 0, 6);

        return ((int) $int) * 1_000_000 + (int) $frac;
    }

    /** Parse a user-entered major amount ("150", "150.5") into minor units. */
    public static function parse(string|int|float $major, Currency $currency): int
    {
        $str = is_string($major) ? trim($major) : number_format((float) $major, 3, '.', '');
        $decimals = $currency === Currency::JOD ? 3 : 2;
        [$int, $frac] = array_pad(explode('.', $str, 2), 2, '');
        $frac = substr(str_pad($frac, $decimals, '0'), 0, $decimals);

        return ((int) $int) * $currency->minorUnit() + (int) $frac;
    }
}
