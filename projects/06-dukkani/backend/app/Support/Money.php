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
        if ($from === Currency::ILS) {
            return $amountMinor;
        }
        $rateMicro = self::decimalToMicro($rate);
        $numerator = $amountMinor * $rateMicro;
        $denominator = 1_000_000;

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

    /** Parse a user-entered major amount ("150", "150.5") into minor units (agorot / cents). */
    public static function parse(string|int|float $major): int
    {
        $str = is_string($major) ? trim($major) : number_format((float) $major, 2, '.', '');
        if (! preg_match('/^(-?)(\d*)(?:\.(\d*))?$/', $str, $m)) {
            throw new \InvalidArgumentException("Invalid amount [$str]");
        }
        $frac = substr(str_pad($m[3] ?? '', 2, '0'), 0, 2);
        $value = ((int) ($m[2] === '' ? '0' : $m[2])) * 100 + (int) $frac;

        return $m[1] === '-' ? -$value : $value;
    }

    /** qty (thousandths) × unit price (minor) → line total in minor units, half-up. */
    public static function lineTotal(int $qtyMilli, int $unitMinor): int
    {
        return intdiv($qtyMilli * $unitMinor + 500, 1000);
    }

    public static function format(int $minor, Currency $currency = Currency::ILS): string
    {
        return $currency->format($minor);
    }
}
