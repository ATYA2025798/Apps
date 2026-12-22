<?php

namespace App\Filament\Support;

use App\Enums\Currency;
use App\Support\Money;
use App\Support\Qty;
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

        // Isolate the figure: in Arabic text a bare "-5.00" prints its sign on the wrong side.
        return $minor < 0 ? "\u{2066}".str_replace(' ', "\u{2069} ", $c->format($minor)) : $c->format($minor);
    }

    public static function qty(?int $milli, ?string $unit = null): string
    {
        return $milli === null ? '-' : Qty::display(Qty::fromMilli($milli)).($unit ? ' '.$unit : '');
    }

    public static function local(?CarbonInterface $dt, string $format = 'Y-m-d H:i'): string
    {
        return $dt ? $dt->copy()->setTimezone('Asia/Gaza')->format($format) : '-';
    }

    /** A ₪ amount input bound to an integer *_minor column (shown in shekels, stored in agorot). */
    public static function moneyInput(string $column, string $label): TextInput
    {
        return TextInput::make($column)->label($label)->suffix('₪')
            ->rule('regex:/^\d+(\.\d{1,2})?$/')->extraInputAttributes(['dir' => 'ltr', 'inputmode' => 'decimal'])
            ->formatStateUsing(fn ($state) => $state === null ? null : number_format($state / 100, 2, '.', ''))
            ->dehydrateStateUsing(fn ($state) => $state === null || $state === '' ? null : Money::parse((string) $state));
    }

    /** A quantity input bound to an integer *_milli column. */
    public static function qtyInput(string $column, string $label): TextInput
    {
        return TextInput::make($column)->label($label)
            ->rule('regex:/^-?\d+(\.\d{1,3})?$/')->extraInputAttributes(['dir' => 'ltr', 'inputmode' => 'decimal'])
            ->formatStateUsing(fn ($state) => $state === null ? null : Qty::display(Qty::fromMilli((int) $state)))
            ->dehydrateStateUsing(fn ($state) => $state === null || $state === '' ? 0 : Qty::toMilli((string) $state));
    }
}
