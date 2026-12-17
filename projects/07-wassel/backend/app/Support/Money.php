<?php

namespace App\Support;

/** Amounts are integer agorot (ILS minor units). */
final class Money
{
    public static function format(?int $agorot, bool $symbol = true): string
    {
        if ($agorot === null) {
            return '—';
        }
        $s = number_format(abs($agorot) / 100, 2, '.', ',');

        return ($agorot < 0 ? '-' : '').$s.($symbol ? ' ₪' : '');
    }

    /** Shekels (form input, may be decimal) → agorot. */
    public static function toMinor(float|int|string|null $shekels): int
    {
        return (int) round(((float) ($shekels ?? 0)) * 100);
    }

    public static function toMajor(?int $agorot): ?float
    {
        return $agorot === null ? null : round($agorot / 100, 2);
    }

    /** Percentage of an amount, rounded half-up to the agora. */
    public static function percent(int $agorot, int $percent): int
    {
        return intdiv($agorot * $percent + 50, 100);
    }
}
