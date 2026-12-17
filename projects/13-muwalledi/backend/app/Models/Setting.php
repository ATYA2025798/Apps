<?php

namespace App\Models;

use App\Enums\Currency;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/** Key/value business settings with config defaults (config/muwalledi.php). */
class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    protected function casts(): array
    {
        return ['value' => 'json'];
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = Cache::rememberForever('muwalledi.settings', fn () => static::query()->pluck('value', 'key')->all());

        return $all[$key] ?? config("muwalledi.defaults.$key", $default);
    }

    public static function set(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget('muwalledi.settings');
    }

    /** @return array<string, mixed> */
    public static function allWithDefaults(): array
    {
        $out = [];
        foreach (array_keys(config('muwalledi.defaults')) as $key) {
            $out[$key] = static::get($key);
        }

        return $out;
    }

    public static function int(string $key): int
    {
        return (int) static::get($key);
    }

    public static function currency(): Currency
    {
        return Currency::from((string) static::get('base_currency'));
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('muwalledi.settings'));
        static::deleted(fn () => Cache::forget('muwalledi.settings'));
    }
}
