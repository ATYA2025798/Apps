<?php

namespace App\Support;

/** Inventory quantities (3 decimals) handled as integer thousandths — exact, no floats, no bcmath needed. */
final class Qty
{
    public static function toMilli(string|int|float|null $qty): int
    {
        if ($qty === null || $qty === '') {
            return 0;
        }
        $str = is_string($qty) ? trim($qty) : number_format((float) $qty, 3, '.', '');
        if (! preg_match('/^(-?)(\d*)(?:\.(\d+))?$/', $str, $m)) {
            throw new \InvalidArgumentException("Invalid quantity [$str]");
        }
        $frac = substr(str_pad($m[3] ?? '', 3, '0'), 0, 3);
        $value = ((int) ($m[2] === '' ? '0' : $m[2])) * 1000 + (int) $frac;

        return $m[1] === '-' ? -$value : $value;
    }

    public static function fromMilli(int $milli): string
    {
        $sign = $milli < 0 ? '-' : '';
        $milli = abs($milli);

        return $sign.intdiv($milli, 1000).'.'.str_pad((string) ($milli % 1000), 3, '0', STR_PAD_LEFT);
    }

    /** "12.500" → "12.5", "3.000" → "3" for display. */
    public static function display(string|int|float|null $qty): string
    {
        $s = self::fromMilli(self::toMilli($qty));

        return rtrim(rtrim($s, '0'), '.');
    }
}
