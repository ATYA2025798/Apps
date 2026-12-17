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

    /** Convert between base and payment currency: rate = ILS per 1 USD. */
    public static function convert(int $amountMinor, Currency $from, Currency $to, string $rate): int
    {
        if ($from === $to) {
            return $amountMinor;
        }
        $rateMicro = self::decimalToMicro($rate);
        if ($rateMicro <= 0) {
            throw new \InvalidArgumentException('Rate must be positive');
        }
        if ($from === Currency::USD) {
            return self::toIlsMinor($amountMinor, $from, $rate);
        }

        // ILS → USD: divide by the rate, half-up.
        return intdiv($amountMinor * 1_000_000 + intdiv($rateMicro, 2), $rateMicro);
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

    public static function format(int $minor, Currency $currency = Currency::ILS): string
    {
        return $currency->format($minor);
    }
}
