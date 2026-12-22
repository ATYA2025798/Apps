<?php

namespace App\Filament\Support;

use App\Enums\Currency;
use App\Enums\ExpiryBand;
use App\Models\Medicine;
use App\Support\Clock;
use App\Support\Money;
use Carbon\CarbonInterface;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\HtmlString;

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

    /** Name and strength; the strength (200 mg/5 ml) keeps its own direction inside Arabic text. */
    public static function medicine(?Medicine $m): ?string
    {
        return $m ? str_replace($m->strength, self::ltr($m->strength), $m->displayName()) : null;
    }

    /** Keeps "200 mg/5 ml" in its own direction inside Arabic text. */
    public static function ltr(string $text): string
    {
        return "\u{2066}{$text}\u{2069}";
    }

    /** Whole shekels, for figures read at a glance. */
    public static function whole(int $minor): string
    {
        return number_format(round($minor / 100)).' ₪';
    }

    /** The same for the Arabic PDFs: their font has no ₪. */
    public static function plain(int $minor): string
    {
        return str_replace('₪', 'شيكل', self::money($minor));
    }

    /** "باقي 74 يوماً" */
    public static function expiry(?CarbonInterface $date): string
    {
        if (! $date) {
            return '-';
        }
        $days = (int) Clock::today()->diffInDays($date, false);

        return match (true) {
            $days < 0 => trans_choice('admin.expiry.ago', -$days),
            $days === 0 => __('admin.expiry.today'),
            $days <= 90 => trans_choice('admin.expiry.days', $days),
            default => trans_choice('admin.expiry.months', intdiv($days, 30)),
        };
    }

    /** What is left of a batch's life as a strip: one pocket a month, twelve at most, amber when it is within 30 days. */
    public static function life(?CarbonInterface $date): HtmlString
    {
        if (! $date) {
            return new HtmlString('-');
        }
        $on = max(0, min(12, (int) ceil((Clock::today()->diffInDays($date, false) + 1) / 30)));
        $strip = str_repeat('<i data-on></i>', $on).str_repeat('<i></i>', 12 - $on);

        return new HtmlString('<span class="dw-life" data-band="'.ExpiryBand::forDate($date)->value.'"><strong>'.e(self::expiry($date)).'</strong>'
            .'<span class="dw-strip" aria-hidden="true">'.$strip.'</span><small class="ui-sub"><bdi>'.$date->toDateString().'</bdi></small></span>');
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
