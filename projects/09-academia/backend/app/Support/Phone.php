<?php

namespace App\Support;

final class Phone
{
    /** Local Palestinian mobile: 05XXXXXXXX */
    public const LOCAL_REGEX = '/^05\d{8}$/';

    /** International E.164: +XXXXXXXX (8–15 digits) */
    public const INTERNATIONAL_REGEX = '/^\+[1-9]\d{7,14}$/';

    /** Either form (for validation rules). */
    public const ANY_REGEX = '/^(05\d{8}|\+[1-9]\d{7,14})$/';

    /** What people really type: spaces, dashes, Arabic digits. */
    public static function normalize(?string $phone): string
    {
        return preg_replace('/[\s\-()]+/u', '', strtr((string) $phone, array_combine(mb_str_split('٠١٢٣٤٥٦٧٨٩۰۱۲۳۴۵۶۷۸۹'), str_split('01234567890123456789'))));
    }

    public static function isLocal(string $phone): bool
    {
        return (bool) preg_match(self::LOCAL_REGEX, $phone);
    }

    public static function isInternational(string $phone): bool
    {
        return (bool) preg_match(self::INTERNATIONAL_REGEX, $phone);
    }

    /** Digits-only international form for wa.me (local 059… → 970 59…). */
    public static function forWhatsApp(string $phone): string
    {
        if (self::isLocal($phone)) {
            return '970'.substr($phone, 1);
        }

        return ltrim($phone, '+');
    }
}
