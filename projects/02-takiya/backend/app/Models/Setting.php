<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    public const DEFAULTS = [
        'org_name' => 'تكية الخير (تجريبية)',
        'org_phone' => '0599000000',
        // Portion rule: "max_members:portions" pairs, ascending; "*" = any larger family.
        'portion_rules' => '3:1,6:2,*:3',
        'usd_to_ils' => '3.700000',
        'jod_to_ils' => '5.200000',
    ];

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    public static function get(string $key): ?string
    {
        return Cache::remember("setting.$key", 300, function () use ($key) {
            return static::query()->find($key)->value ?? (self::DEFAULTS[$key] ?? null);
        });
    }

    public static function put(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget("setting.$key");
    }
}
