<?php

namespace App\Actions\Sharing;

use App\Models\Delivery;
use App\Models\Setting;
use App\Models\ShareLink;
use Illuminate\Support\Str;

/**
 * Unguessable 32-character token (Str::random uses random_bytes → ~190 bits of entropy).
 * One active link per delivery: re-approving returns the existing link.
 */
class CreateShareLink
{
    public const TOKEN_LENGTH = 32;

    public function handle(Delivery $delivery): ShareLink
    {
        $existing = ShareLink::query()->where('delivery_id', $delivery->id)->latest('id')->first();
        if ($existing && ! $existing->isExpired()) {
            return $existing;
        }

        do {
            $token = Str::random(self::TOKEN_LENGTH);
        } while (ShareLink::query()->where('token', $token)->exists());

        $ttl = (int) (Setting::get('share_link_ttl_days') ?? 180);

        return ShareLink::create([
            'delivery_id' => $delivery->id,
            'token' => $token,
            'expires_at' => $ttl > 0 ? now()->addDays($ttl) : null,
        ]);
    }
}
