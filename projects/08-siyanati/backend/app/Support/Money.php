<?php

namespace App\Support;

/** Money is stored as integer agorot (1 ₪ = 100). */
final class Money
{
    public static function format(?int $minor, string $currency = 'ILS'): string
    {
        if ($minor === null) {
            return '—';
        }
        $symbol = match ($currency) {
            'USD' => '$', 'JOD' => 'JD', default => '₪',
        };
        $value = $minor % 100 === 0 ? number_format(intdiv($minor, 100)) : number_format($minor / 100, 2);

        return $value.' '.$symbol;
    }

    /** "12.5" (shekels, as typed in a form) → 1250 agorot. */
    public static function toMinor(int|float|string|null $major): int
    {
        return (int) round(((float) ($major ?? 0)) * 100);
    }

    public static function toMajor(?int $minor): ?float
    {
        return $minor === null ? null : $minor / 100;
    }
}
