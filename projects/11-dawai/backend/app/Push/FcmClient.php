<?php

namespace App\Push;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Firebase Cloud Messaging, HTTP v1. Push stays off until the service account file exists. */
class FcmClient
{
    private const SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    public static function enabled(): bool
    {
        $path = self::path();

        return $path !== null && is_file($path);
    }

    public static function path(): ?string
    {
        $path = config('services.fcm.credentials');
        if (! is_string($path) || $path === '') {
            return null;
        }

        return preg_match('#^([a-zA-Z]:)?[\\\\/]#', $path) ? $path : base_path($path);
    }

    /** @param array<string, mixed> $message everything except the target */
    public function send(string $installationId, array $message): Response
    {
        $url = 'https://fcm.googleapis.com/v1/projects/'.$this->account()['project_id'].'/messages:send';

        return Http::withToken($this->accessToken())->timeout(15)->connectTimeout(10)
            ->post($url, ['message' => ['fid' => $installationId] + $message]);
    }

    /** Google's short-lived access token (one hour), kept for 50 minutes. */
    public function accessToken(): string
    {
        return Cache::remember($this->cacheKey(), 3000, function (): string {
            $account = $this->account();
            $now = time();
            $unsigned = $this->encode(['alg' => 'RS256', 'typ' => 'JWT']).'.'.$this->encode([
                'iss' => $account['client_email'], 'scope' => self::SCOPE, 'aud' => self::TOKEN_URL, 'iat' => $now, 'exp' => $now + 3600,
            ]);
            if (! openssl_sign($unsigned, $signature, $account['private_key'], OPENSSL_ALGO_SHA256)) {
                throw new RuntimeException('The private key in the Firebase service account file is not valid.');
            }

            return Http::asForm()->timeout(15)->connectTimeout(10)->post(self::TOKEN_URL, [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $unsigned.'.'.$this->base64Url($signature),
            ])->throw()->json('access_token');
        });
    }

    public function forgetAccessToken(): void
    {
        Cache::forget($this->cacheKey());
    }

    private function cacheKey(): string
    {
        return 'fcm.access_token.'.sha1($this->account()['client_email']);
    }

    /** @return array{project_id: string, client_email: string, private_key: string} */
    private function account(): array
    {
        $account = self::enabled() ? json_decode((string) file_get_contents((string) self::path()), true) : null;
        foreach (['project_id', 'client_email', 'private_key'] as $key) {
            if (! is_string($account[$key] ?? null)) {
                throw new RuntimeException("The Firebase service account file is missing or has no \"$key\".");
            }
        }

        return $account;
    }

    /** @param array<string, mixed> $part */
    private function encode(array $part): string
    {
        return $this->base64Url((string) json_encode($part, JSON_UNESCAPED_SLASHES));
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
