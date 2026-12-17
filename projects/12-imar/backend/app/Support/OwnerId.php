<?php

namespace App\Support;

/**
 * Owner national ID: stored encrypted (model cast) and as a keyed hash for duplicate matching,
 * so the plain number never needs to be decrypted to compare two units.
 */
final class OwnerId
{
    /** Digits only (IDs are typed with spaces or dashes in the field). */
    public static function normalize(?string $id): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $id);

        return $digits === '' ? null : $digits;
    }

    public static function hash(?string $id): ?string
    {
        $n = self::normalize($id);

        return $n === null ? null : hash_hmac('sha256', $n, (string) config('app.key'));
    }

    /** For screens: only the last 3 digits. */
    public static function mask(?string $id): string
    {
        $n = self::normalize($id);

        return $n === null ? '—' : str_repeat('•', max(0, strlen($n) - 3)).substr($n, -3);
    }
}
