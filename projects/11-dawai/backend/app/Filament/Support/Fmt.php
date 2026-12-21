<?php

namespace App\Filament\Support;

use App\Enums\Currency;
use App\Enums\ExpiryBand;
use App\Support\Clock;
use App\Support\Money;
use Carbon\CarbonInterface;
use Filament\Forms\Components\TextInput;

final class Fmt
{
    public static function money(?int $minor, Currency|string|null $currency = Currency::ILS): string
    {
        if ($minor === null) {
            return '-';
        }
        $c = $currency instanceof Currency ? $currency : Currency::from($currency ?? 'ILS');

        return $c->format($minor);
    }

    public static function local(?CarbonInterface $dt, string $format = 'Y-m-d H:i'): string
    {
        return $dt ? $dt->copy()->setTimezone(config('dawai.display_timezone'))->format($format) : '-';
    }

    /** "2027-03-01 · 74 يوماً" with the band colour used by badges. */
    public static function expiry(?CarbonInterface $date): string
    {
        if (! $date) {
            return '-';
        }
        $days = (int) Clock::today()->diffInDays($date, false);

        return $date->toDateString().' · '.($days < 0 ? __('admin.expiry.ago', ['n' => abs($days)]) : __('admin.expiry.in', ['n' => $days]));
    }

    public static function bandColor(?CarbonInterface $date): string
    {
        return $date ? ExpiryBand::forDate($date)->color() : 'gray';
    }

    /** A ₪ amount input bound to an integer *_minor column (shown in shekels, stored in agorot). */
    public static function moneyInput(string $column, string $label): TextInput
    {
        return TextInput::make($column)->label($label)->suffix('₪')
            ->rule('regex:/^\d+(\.\d{1,2})?$/')->extraInputAttributes(['dir' => 'ltr', 'inputmode' => 'decimal'])
            ->formatStateUsing(fn ($state) => $state === null ? null : number_format($state / 100, 2, '.', ''))
            ->dehydrateStateUsing(fn ($state) => $state === null || $state === '' ? null : Money::parse((string) $state));
    }
}
