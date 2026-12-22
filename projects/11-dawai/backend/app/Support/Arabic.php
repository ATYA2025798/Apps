<?php

namespace App\Support;

/** People type "اموكسال" for "أموكسال" and "ه" for "ة": both sides of a search are folded to the same letters. */
final class Arabic
{
    private const FOLD = ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ة' => 'ه', 'ى' => 'ي'];

    public static function fold(string $text): string
    {
        return strtr($text, self::FOLD);
    }

    /** The same folding as an SQL expression over a column (a fixed name from our code, never user input). */
    public static function sql(string $column): string
    {
        foreach (self::FOLD as $from => $to) {
            $column = "REPLACE($column, '$from', '$to')";
        }

        return $column;
    }
}
