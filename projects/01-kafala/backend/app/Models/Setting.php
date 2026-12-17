<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    public const DEFAULTS = [
        'org_name' => 'جمعية كفالة الخيرية (تجريبية)',
        'org_phone' => '0599000000',
        'share_link_ttl_days' => '180',
        'whatsapp_template' => "السلام عليكم {sponsor}،\nوصلت كفالة شهر {month} إلى {orphan} بحمد الله.\nشاهد فيديو الاستلام: {link}\n— {org}",
        'video_max_seconds' => '180',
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
