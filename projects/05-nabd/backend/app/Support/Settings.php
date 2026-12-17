<?php

namespace App\Support;

use App\Enums\Component;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

/**
 * Admin-editable settings (spec §2 "settings"): waiting days per component and notification batching.
 * Stored as key/value rows, cached for a minute, falling back to the defaults below.
 */
final class Settings
{
    public const DEFAULTS = [
        'waiting_days_whole' => 56,
        'waiting_days_platelets' => 7,
        'waiting_days_plasma' => 28,
        'batch_size' => 20,
        'batch_interval_minutes' => 15,
        'lives_per_donation' => 3,
    ];

    /** Inclusive bounds enforced by the settings form and API. */
    public const BOUNDS = [
        'waiting_days_whole' => [1, 365],
        'waiting_days_platelets' => [1, 365],
        'waiting_days_plasma' => [1, 365],
        'batch_size' => [1, 500],
        'batch_interval_minutes' => [1, 1440],
        'lives_per_donation' => [1, 10],
    ];

    /** @return array<string, int> */
    public static function all(): array
    {
        $stored = Cache::remember('nabd.settings', 60, fn () => Setting::query()->pluck('value', 'key')->all());

        $out = [];
        foreach (self::DEFAULTS as $key => $default) {
            $out[$key] = isset($stored[$key]) ? (int) $stored[$key] : $default;
        }

        return $out;
    }

    public static function get(string $key): int
    {
        return self::all()[$key] ?? self::DEFAULTS[$key];
    }

    /** @param array<string, int|string> $values */
    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            if (! array_key_exists($key, self::DEFAULTS)) {
                continue;
            }
            [$min, $max] = self::BOUNDS[$key];
            $value = max($min, min($max, (int) $value));
            Setting::query()->updateOrCreate(['key' => $key], ['value' => (string) $value]);
        }
        Cache::forget('nabd.settings');
    }

    public static function waitingDays(Component $component): int
    {
        return self::get($component->waitingSettingKey());
    }
}
