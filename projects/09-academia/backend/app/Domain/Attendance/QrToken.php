<?php

namespace App\Domain\Attendance;

use Carbon\CarbonImmutable;

/**
 * Rotating attendance QR (spec §3): payload = session id + nonce + expiry, signed with HMAC-SHA256.
 *
 * Format: ACA1.<sessionId>.<expUnix>.<nonce>.<signature>
 * - signature = base64url(HMAC-SHA256("ACA1.<sessionId>.<expUnix>.<nonce>", secret))
 * - The trainer screen asks for a fresh payload every `rotate` seconds; each stays valid for `ttl` seconds.
 * Verification is constant-time and rejects: malformed, bad signature, expired, and expiry too far in the future.
 */
final class QrToken
{
    public const PREFIX = 'ACA1';

    public function __construct(
        private readonly string $secret,
        private readonly int $ttlSeconds = 45,
    ) {
        if (strlen($secret) < 16) {
            throw new \InvalidArgumentException('QR secret is too short.');
        }
    }

    public static function fromConfig(): self
    {
        $secret = (string) (config('academia.qr_secret') ?: hash_hmac('sha256', 'academia-attendance-qr', (string) config('app.key')));

        return new self($secret, (int) config('academia.qr_ttl_seconds', 45));
    }

    public function ttl(): int
    {
        return $this->ttlSeconds;
    }

    public function issue(int $sessionId, CarbonImmutable $now, ?string $nonce = null): QrPayload
    {
        $nonce ??= self::base64url(random_bytes(9));
        $exp = $now->getTimestamp() + $this->ttlSeconds;
        $body = self::PREFIX.'.'.$sessionId.'.'.$exp.'.'.$nonce;

        return new QrPayload($body.'.'.$this->sign($body), $sessionId, CarbonImmutable::createFromTimestampUTC($exp));
    }

    /** @throws InvalidQrException */
    public function verify(string $payload, CarbonImmutable $now): int
    {
        $parts = explode('.', trim($payload));
        if (count($parts) !== 5 || $parts[0] !== self::PREFIX || ! ctype_digit($parts[1]) || ! ctype_digit($parts[2])
            || ! preg_match('/^[A-Za-z0-9_-]{4,32}$/', $parts[3])) {
            throw new InvalidQrException('malformed');
        }
        [$prefix, $sessionId, $exp, $nonce, $signature] = $parts;
        $body = $prefix.'.'.$sessionId.'.'.$exp.'.'.$nonce;
        if (! hash_equals($this->sign($body), $signature)) {
            throw new InvalidQrException('bad_signature');
        }
        $nowTs = $now->getTimestamp();
        if ((int) $exp < $nowTs) {
            throw new InvalidQrException('expired');
        }
        if ((int) $exp > $nowTs + $this->ttlSeconds + 5) {
            // A validly-signed payload can never expire this far ahead; treat as forged/clock abuse.
            throw new InvalidQrException('bad_signature');
        }

        return (int) $sessionId;
    }

    private function sign(string $body): string
    {
        return self::base64url(hash_hmac('sha256', $body, $this->secret, true));
    }

    private static function base64url(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
