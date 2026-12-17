<?php

namespace App\Auth;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

/**
 * Patient sign-in by phone + one-time code (spec §4 "OTP وهمي في البيئة التجريبية").
 * Outside production the code is always 123456 and is returned to the caller so the demo works without SMS.
 * Codes expire after 5 minutes and allow 5 attempts.
 */
class OtpService
{
    public const DEMO_CODE = '123456';

    public const TTL_SECONDS = 300;

    public const MAX_ATTEMPTS = 5;

    public function __construct(private OtpSender $sender) {}

    public static function isDemo(): bool
    {
        return ! app()->isProduction();
    }

    /** @return string|null the code when in demo mode (to show in the app), otherwise null */
    public function issue(string $phone): ?string
    {
        $code = self::isDemo() ? self::DEMO_CODE : (string) random_int(100000, 999999);
        Cache::put($this->key($phone), ['hash' => Hash::make($code), 'attempts' => 0], self::TTL_SECONDS);
        $this->sender->send($phone, $code);

        return self::isDemo() ? $code : null;
    }

    public function verify(string $phone, string $code): bool
    {
        $entry = Cache::get($this->key($phone));
        if (! $entry || $entry['attempts'] >= self::MAX_ATTEMPTS) {
            return false;
        }
        if (! Hash::check($code, $entry['hash'])) {
            $entry['attempts']++;
            Cache::put($this->key($phone), $entry, self::TTL_SECONDS);

            return false;
        }
        Cache::forget($this->key($phone));

        return true;
    }

    private function key(string $phone): string
    {
        return 'otp:'.$phone;
    }
}
