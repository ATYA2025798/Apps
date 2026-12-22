<?php

namespace App\Filament\Support;

use App\Enums\Currency;
use App\Models\Setting;
use App\Support\Money;
use Carbon\CarbonInterface;
use Filament\Forms\Components\TextInput;

final class Fmt
{
    public static function money(?int $minor, Currency|string|null $currency = null): string
    {
        if ($minor === null) {
            return '-';
        }
        $c = $currency instanceof Currency ? $currency : ($currency ? Currency::from($currency) : Setting::currency());

        // A left-to-right mark keeps the minus in front of the digits inside right-to-left text.
        return ($minor < 0 ? "\u{200E}" : '').$c->format($minor);
    }

    /** Money with an explicit sign for ledger movements and session differences. */
    public static function signed(int $minor): string
    {
        return ($minor > 0 ? "\u{200E}+" : '').self::money($minor);
    }

    public static function local(?CarbonInterface $dt, string $format = 'Y-m-d H:i'): string
    {
        return $dt ? $dt->copy()->setTimezone(config('muwalledi.display_timezone'))->format($format) : '-';
    }

    /** A money input bound to an integer *_minor column (shown in major units, stored in minor). */
    public static function moneyInput(string $column, string $label): TextInput
    {
        return TextInput::make($column)->label($label)->suffix(fn () => Setting::currency()->symbol())
            ->rule('regex:/^\d+(\.\d{1,2})?$/')->extraInputAttributes(['dir' => 'ltr', 'inputmode' => 'decimal'])
            ->formatStateUsing(fn ($state) => $state === null ? null : number_format($state / 100, 2, '.', ''))
            ->dehydrateStateUsing(fn ($state) => $state === null || $state === '' ? null : Money::parse((string) $state));
    }
}
