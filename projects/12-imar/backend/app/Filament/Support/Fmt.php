<?php

namespace App\Filament\Support;

use App\Support\Money;
use Illuminate\Support\HtmlString;

final class Fmt
{
    /** Whole dollars, for figures read at a glance. */
    public static function whole(int $minor): string
    {
        return self::ltr(Money::symbol().' '.number_format(round($minor / 100)));
    }

    /** Millions with one decimal, for the few totals that are that big. */
    public static function short(int $minor): string
    {
        $major = $minor / 100;

        return abs($major) < 1_000_000 ? self::whole($minor) : self::ltr(Money::symbol().' '.number_format($major / 1_000_000, 1)).' '.__('admin.million');
    }

    /** Keeps "$ 1,200" or a coordinate pair in its own direction inside Arabic text. */
    public static function ltr(string $text): string
    {
        return "\u{2066}{$text}\u{2069}";
    }

    /** The lit window: a family lives there although the home is not safe. The only amber in the product. */
    public static function lit(bool $lit): ?HtmlString
    {
        return $lit ? new HtmlString('<span class="im-lit">'.e(__('admin.widgets.unsafe_occupied')).'</span>') : null;
    }
}
