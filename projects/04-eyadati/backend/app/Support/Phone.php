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

    public static function isLocal(string $phone): bool
    {
        return (bool) preg_match(self::LOCAL_REGEX, $phone);
    }

    public static function isInternational(string $phone): bool
    {
        return (bool) preg_match(self::INTERNATIONAL_REGEX, $phone);
    }

    /**
     * Every way to type the same mobile: 059…, +97059…, +97259….
     *
     * @return list<string>
     */
    public static function variants(string $phone): array
    {
        if (! preg_match('/^(?:0|\+97[02])(5\d{8})$/', $phone, $m)) {
            return [$phone];
        }

        return ['0'.$m[1], '+970'.$m[1], '+972'.$m[1]];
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
