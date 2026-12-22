<?php

namespace App\Filament\Support;

use Illuminate\Support\HtmlString;

/** Days left, drawn as a loaded bar: plates of 30, 10, 5 and 1. The app loads the same bar in lib/core/widgets/bar_scene.dart. */
final class Plates
{
    public const array WEIGHTS = [30, 10, 5, 1];

    /** @return list<int> heaviest first */
    public static function load(int $days): array
    {
        $out = [];
        foreach (self::WEIGHTS as $w) {
            for (; $days >= $w; $days -= $w) {
                $out[] = $w;
            }
        }

        return $out;
    }

    public static function html(int $days, bool $frozen = false): HtmlString
    {
        $bar = implode('', array_map(fn (int $w) => '<i data-w="'.$w.'"></i>', self::load($days)));
        $tone = $frozen ? ' data-cold' : ($days <= 3 ? ' data-few' : '');

        return new HtmlString('<span class="lq-load"'.$tone.'><b>'.$days.'</b><span class="lq-bar" aria-hidden="true">'.$bar.'</span></span>');
    }
}
