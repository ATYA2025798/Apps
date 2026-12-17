<?php

namespace App\Support;

/** Amounts are integer minor units (cents) in the business currency (config imar.currency, default USD). */
final class Money
{
    public static function currency(): string
    {
        return (string) config('imar.currency', 'USD');
    }

    public static function symbol(?string $currency = null): string
    {
        return match ($currency ?? self::currency()) {
            'USD' => '$',
            'ILS' => '₪',
            'JOD' => 'JD',
            'EUR' => '€',
            default => $currency ?? self::currency(),
        };
    }

    public static function format(?int $minor, bool $symbol = true, ?string $currency = null): string
    {
        if ($minor === null) {
            return '—';
        }
        $s = number_format(abs($minor) / 100, 2, '.', ',');

        return ($minor < 0 ? '-' : '').($symbol ? self::symbol($currency).' ' : '').$s;
    }

    /** Major (form input, may be decimal) → minor. */
    public static function toMinor(float|int|string|null $major): int
    {
        return (int) round(((float) ($major ?? 0)) * 100);
    }

    public static function toMajor(?int $minor): ?float
    {
        return $minor === null ? null : round($minor / 100, 2);
    }

    /** quantity (2 decimals) × unit price (minor) → minor, rounded half-up to the cent. */
    public static function lineTotal(float|string $quantity, int $unitPrice): int
    {
        $qtyHundredths = (int) round(((float) $quantity) * 100);

        return intdiv($qtyHundredths * $unitPrice + 50, 100);
    }
}
